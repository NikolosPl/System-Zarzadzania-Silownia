<?php
require_once('../config/config.php');
require_once('../config/rate_limit.php');
header('Content-Type: application/json');

function stripe_debug_log(string $message): void
{
    $logDir = __DIR__ . '/../../../logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0775, true);
    }

    @file_put_contents($logDir . '/stripe_debug.log', date('c') . ' ' . $message . "\n", FILE_APPEND);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

app_rate_limit_enforce('check_payment_status', 40, 300);
csrf_require();

if (!isset($_SESSION['id_uzytkownika'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Musisz być zalogowany.']);
    exit;
}

if (!defined('STRIPE_IS_CONFIGURED') || !STRIPE_IS_CONFIGURED) {
    http_response_code(500);
    echo json_encode(['error' => defined('STRIPE_CONFIG_ERROR') && STRIPE_CONFIG_ERROR !== '' ? STRIPE_CONFIG_ERROR : 'Błąd konfiguracji Stripe.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$paymentIntentId = trim((string) ($input['paymentIntentId'] ?? ''));
if ($paymentIntentId === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Brak paymentIntentId']);
    exit;
}

$ownerCheck = mysqli_prepare($mysqli, 'SELECT id_uzytkownika FROM platnosci WHERE stripe_payment_id = ? LIMIT 1');
if (!$ownerCheck) {
    http_response_code(500);
    echo json_encode(['error' => 'Blad serwera.']);
    exit;
}
mysqli_stmt_bind_param($ownerCheck, 's', $paymentIntentId);
mysqli_stmt_execute($ownerCheck);
$ownerRes = mysqli_stmt_get_result($ownerCheck);
$ownerRow = mysqli_fetch_assoc($ownerRes);

if (!$ownerRow || (int) $ownerRow['id_uzytkownika'] !== (int) $_SESSION['id_uzytkownika']) {
    http_response_code(403);
    echo json_encode(['error' => 'Brak dostepu do tej platnosci.']);
    exit;
}

try {
    // retrieve PaymentIntent from Stripe
    $pi = \Stripe\PaymentIntent::retrieve($paymentIntentId);
    $status = $pi->status ?? null;

    // if succeeded, ensure DB updated and karnet assigned
    if ($status === 'succeeded') {
        // update platnosci
        $up = mysqli_prepare($mysqli, "UPDATE platnosci SET status = 'sukces' WHERE stripe_payment_id = ?");
        mysqli_stmt_bind_param($up, 's', $paymentIntentId);
        mysqli_stmt_execute($up);

        // get platnosc row
        $sel = mysqli_prepare($mysqli, "SELECT id_platnosci, id_uzytkownika, id_karnetu FROM platnosci WHERE stripe_payment_id = ? LIMIT 1");
        mysqli_stmt_bind_param($sel, 's', $paymentIntentId);
        mysqli_stmt_execute($sel);
        $res = mysqli_stmt_get_result($sel);
        $row = mysqli_fetch_assoc($res);

        if ($row) {
            $id_u = (int) $row['id_uzytkownika'];
            $id_k = (int) $row['id_karnetu'];

            // add columns if missing
            @mysqli_query($mysqli, "ALTER TABLE uzytkownicy_karnety ADD COLUMN IF NOT EXISTS data_poczatkowa DATETIME NULL, ADD COLUMN IF NOT EXISTS data_koncowa DATETIME NULL");

            // compute dates
            $kStmt = mysqli_prepare($mysqli, "SELECT typ FROM karnety WHERE id_karnetu = ? LIMIT 1");
            mysqli_stmt_bind_param($kStmt, 'i', $id_k);
            mysqli_stmt_execute($kStmt);
            $kRes = mysqli_stmt_get_result($kStmt);
            $krow = mysqli_fetch_assoc($kRes);
            $typ = mb_strtolower($krow['typ'] ?? '', 'UTF-8');

            $startDate = new DateTime('now');
            $endDate = clone $startDate;
            if (preg_match('/(\d+)\s*miesi(?:ąc|ace)/u', $typ, $m)) {
                $months = (int) $m[1];
                $endDate->modify("+{$months} months");
            } elseif (strpos($typ, 'weekend') !== false) {
                $endDate->modify('+2 days');
            } else {
                $endDate->modify('+30 days');
            }
            $startStr = $startDate->format('Y-m-d H:i:s');
            $endStr = $endDate->format('Y-m-d H:i:s');

            // insert if not overlapping
            $insCheck = mysqli_prepare($mysqli, "SELECT COUNT(*) AS c FROM uzytkownicy_karnety WHERE id_uzytkownicy = ? AND id_karnety = ? AND data_koncowa > NOW()");
            mysqli_stmt_bind_param($insCheck, 'ii', $id_u, $id_k);
            mysqli_stmt_execute($insCheck);
            $icRes = mysqli_stmt_get_result($insCheck);
            $icRow = mysqli_fetch_assoc($icRes);
            if (!$icRow || (int) $icRow['c'] === 0) {
                $ins = mysqli_prepare($mysqli, "INSERT INTO uzytkownicy_karnety (id_uzytkownicy, id_karnety, data_poczatkowa, data_koncowa) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($ins, 'iiss', $id_u, $id_k, $startStr, $endStr);
                mysqli_stmt_execute($ins);
                stripe_debug_log("CHECK_STATUS_ACTIVATED user={$id_u} karnet={$id_k} start={$startStr} end={$endStr}");
            }
        }

        echo json_encode(['status' => 'succeeded', 'activated' => true]);
        exit;
    }

    echo json_encode(['status' => $status, 'activated' => false]);
} catch (Exception $e) {
    stripe_debug_log('CHECK_STATUS_ERROR: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Wystapil blad podczas sprawdzania statusu platnosci.']);
}

