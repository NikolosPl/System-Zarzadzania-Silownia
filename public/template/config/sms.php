<?php

require_once __DIR__ . '/env.php';
app_load_env();

function normalize_sms_phone(string $phoneRaw): ?string
{
    $phone = trim($phoneRaw);
    if ($phone === '') {
        return null;
    }

    $phone = preg_replace('/[^0-9+]/', '', $phone) ?? '';
    if ($phone === '') {
        return null;
    }

    if (strpos($phone, '00') === 0) {
        $phone = '+' . substr($phone, 2);
    }

    if ($phone !== '' && $phone[0] !== '+') {
        if (preg_match('/^\d{9}$/', $phone)) {
            $phone = '+48' . $phone;
        } elseif (preg_match('/^48\d{9}$/', $phone)) {
            $phone = '+' . $phone;
        }
    }

    if (!preg_match('/^\+[1-9]\d{7,14}$/', $phone)) {
        return null;
    }

    return $phone;
}

function ensure_sms_log_table(mysqli $mysqli): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

    $sql = "CREATE TABLE IF NOT EXISTS sms_powiadomienia_log (
        id_log INT(11) NOT NULL AUTO_INCREMENT,
        id_uzytkownika INT(11) NOT NULL,
        typ_powiadomienia VARCHAR(50) NOT NULL,
        unikatowy_klucz VARCHAR(120) NOT NULL,
        numer_tel VARCHAR(30) NOT NULL,
        tresc VARCHAR(255) NOT NULL,
        status ENUM('wyslane', 'blad') NOT NULL DEFAULT 'wyslane',
        blad_techniczny VARCHAR(255) DEFAULT NULL,
        data_wysylki DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id_log),
        UNIQUE KEY uniq_sms_user_type_key (id_uzytkownika, typ_powiadomienia, unikatowy_klucz),
        KEY idx_sms_user_date (id_uzytkownika, data_wysylki)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    @mysqli_query($mysqli, $sql);
    $ensured = true;
}

function has_sms_log(mysqli $mysqli, int $userId, string $type, string $key): bool
{
    $stmt = mysqli_prepare($mysqli, 'SELECT 1 FROM sms_powiadomienia_log WHERE id_uzytkownika = ? AND typ_powiadomienia = ? AND unikatowy_klucz = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'iss', $userId, $type, $key);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return (bool) mysqli_fetch_row($result);
}

function save_sms_log(mysqli $mysqli, int $userId, string $type, string $key, string $phone, string $message, bool $success, string $error = ''): void
{
    $status = $success ? 'wyslane' : 'blad';
    $error = $error !== '' ? mb_substr($error, 0, 255) : null;

    $stmt = mysqli_prepare(
        $mysqli,
        'INSERT INTO sms_powiadomienia_log (id_uzytkownika, typ_powiadomienia, unikatowy_klucz, numer_tel, tresc, status, blad_techniczny) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE data_wysylki = VALUES(data_wysylki), status = VALUES(status), blad_techniczny = VALUES(blad_techniczny), tresc = VALUES(tresc), numer_tel = VALUES(numer_tel)'
    );

    if (!$stmt) {
        return;
    }

    mysqli_stmt_bind_param($stmt, 'issssss', $userId, $type, $key, $phone, $message, $status, $error);
    mysqli_stmt_execute($stmt);
}

function send_sms_twilio(string $toPhone, string $message, string &$error = ''): bool
{
    $sid = app_env('TWILIO_ACCOUNT_SID', '');
    $token = app_env('TWILIO_AUTH_TOKEN', '');
    $from = app_env('TWILIO_FROM_NUMBER', '');

    if ($sid === '' || $token === '' || $from === '') {
        $error = 'Brak konfiguracji TWILIO_ACCOUNT_SID / TWILIO_AUTH_TOKEN / TWILIO_FROM_NUMBER.';
        return false;
    }

    if (!function_exists('curl_init')) {
        $error = 'Brak rozszerzenia cURL do wysyłki SMS.';
        return false;
    }

    $endpoint = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json';

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_USERPWD => $sid . ':' . $token,
        CURLOPT_POSTFIELDS => http_build_query([
            'From' => $from,
            'To' => $toPhone,
            'Body' => $message,
        ]),
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    unset($ch);

    if ($response === false || $httpCode < 200 || $httpCode >= 300) {
        $error = $curlError !== '' ? $curlError : ('Twilio HTTP ' . $httpCode . ' - ' . mb_substr((string) $response, 0, 160));
        return false;
    }

    return true;
}

function send_sms_notification(string $toPhone, string $message, string &$error = ''): bool
{
    $provider = strtolower(trim((string) (getenv('SMS_PROVIDER') ?: 'twilio')));

    if ($provider === 'twilio') {
        return send_sms_twilio($toPhone, $message, $error);
    }

    $error = 'Nieznany SMS_PROVIDER: ' . $provider;
    return false;
}

function maybe_send_membership_sms_notifications(mysqli $mysqli, int $userId): array
{
    ensure_sms_log_table($mysqli);

    $result = [
        'sent' => 0,
        'failed' => 0,
        'errors' => [],
    ];

    $userStmt = mysqli_prepare($mysqli, 'SELECT id_uzytkownika, imie, numer_tel, notify_sms FROM uzytkownicy WHERE id_uzytkownika = ? LIMIT 1');
    if (!$userStmt) {
        return $result;
    }

    mysqli_stmt_bind_param($userStmt, 'i', $userId);
    mysqli_stmt_execute($userStmt);
    $userRes = mysqli_stmt_get_result($userStmt);
    $user = mysqli_fetch_assoc($userRes);

    if (!$user || (int)($user['notify_sms'] ?? 0) !== 1) {
        return $result;
    }

    $phone = normalize_sms_phone((string)($user['numer_tel'] ?? ''));
    if ($phone === null) {
        return $result;
    }

    $name = trim((string)($user['imie'] ?? ''));
    if ($name === '') {
        $name = 'Kliencie';
    }

    $kStmt = mysqli_prepare(
        $mysqli,
        'SELECT k.typ, uk.data_poczatkowa, uk.data_koncowa
         FROM uzytkownicy_karnety uk
         JOIN karnety k ON k.id_karnetu = uk.id_karnety
         WHERE uk.id_uzytkownicy = ?
         ORDER BY uk.data_koncowa DESC
         LIMIT 1'
    );

    if (!$kStmt) {
        return $result;
    }

    mysqli_stmt_bind_param($kStmt, 'i', $userId);
    mysqli_stmt_execute($kStmt);
    $kRes = mysqli_stmt_get_result($kStmt);
    $karnet = mysqli_fetch_assoc($kRes);

    if (!$karnet || empty($karnet['data_poczatkowa']) || empty($karnet['data_koncowa'])) {
        return $result;
    }

    $now = new DateTimeImmutable('now');
    $start = new DateTimeImmutable((string)$karnet['data_poczatkowa']);
    $end = new DateTimeImmutable((string)$karnet['data_koncowa']);

    if ($end <= $now) {
        return $result;
    }

    $sendAndLog = function (string $type, string $key, string $message) use ($mysqli, $userId, $phone, &$result): void {
        if (has_sms_log($mysqli, $userId, $type, $key)) {
            return;
        }

        $error = '';
        $ok = send_sms_notification($phone, $message, $error);
        save_sms_log($mysqli, $userId, $type, $key, $phone, $message, $ok, $error);

        if ($ok) {
            $result['sent']++;
        } else {
            $result['failed']++;
            $result['errors'][] = $error;
        }
    };

    if ($start <= $now) {
        $streakDays = max(1, (int)$start->diff($now)->days + 1);
        $streakKey = 'seria-' . $now->format('Y-m-d');
        $streakMessage = 'Silownia: ' . $name . ', Twoja seria aktywnego karnetu trwa juz ' . $streakDays . ' dni. Tak trzymac!';
        $sendAndLog('seria_dni', $streakKey, $streakMessage);
    }

    $secondsLeft = $end->getTimestamp() - $now->getTimestamp();
    if ($secondsLeft > 0 && $secondsLeft <= 86400) {
        $hoursLeft = max(1, (int)ceil($secondsLeft / 3600));
        $expiryKey = 'koniec-' . $end->format('YmdHi');
        $expiryMessage = 'Silownia: Twoj karnet wygasa za okolo ' . $hoursLeft . ' godz. Przedluz go, aby nie stracic dostepu.';
        $sendAndLog('koniec_karnetu', $expiryKey, $expiryMessage);
    }

    return $result;
}

function send_test_sms_for_user(mysqli $mysqli, int $userId): array
{
    ensure_sms_log_table($mysqli);

    $result = [
        'ok' => false,
        'message' => '',
    ];

    $userStmt = mysqli_prepare($mysqli, 'SELECT id_uzytkownika, numer_tel, notify_sms FROM uzytkownicy WHERE id_uzytkownika = ? LIMIT 1');
    if (!$userStmt) {
        $result['message'] = 'Nie mozna pobrac danych uzytkownika.';
        return $result;
    }

    mysqli_stmt_bind_param($userStmt, 'i', $userId);
    mysqli_stmt_execute($userStmt);
    $userRes = mysqli_stmt_get_result($userStmt);
    $user = mysqli_fetch_assoc($userRes);

    if (!$user) {
        $result['message'] = 'Nie znaleziono uzytkownika.';
        return $result;
    }

    if ((int)($user['notify_sms'] ?? 0) !== 1) {
        $result['message'] = 'Aby wyslac test, wlacz zgode na SMS.';
        return $result;
    }

    $phone = normalize_sms_phone((string)($user['numer_tel'] ?? ''));
    if ($phone === null) {
        $result['message'] = 'Brak poprawnego numeru telefonu do testu.';
        return $result;
    }

    $key = 'test-' . date('YmdHi');
    if (has_sms_log($mysqli, $userId, 'test_sms', $key)) {
        $result['message'] = 'Testowy SMS byl juz wyslany w tej minucie. Sprobuj ponownie za chwile.';
        return $result;
    }

    $msg = 'Silownia: To jest testowe powiadomienie SMS. Ustawienia dzialaja poprawnie.';
    $error = '';
    $ok = send_sms_notification($phone, $msg, $error);
    save_sms_log($mysqli, $userId, 'test_sms', $key, $phone, $msg, $ok, $error);

    if ($ok) {
        $result['ok'] = true;
        $result['message'] = 'Wyslano testowy SMS na numer ' . $phone . '.';
    } else {
        $result['message'] = 'Nie udalo sie wyslac testowego SMS: ' . ($error !== '' ? $error : 'blad techniczny');
    }

    return $result;
}
