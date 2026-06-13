<?php
require_once('../config/config.php');
require_once('../config/rate_limit.php');
require_once('../config/audit_log.php');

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
    exit;
}

app_rate_limit_enforce('stripe_webhook', 200, 300);

$endpoint_secret = STRIPE_WEBHOOK_SECRET;
$payload = @file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

if ($endpoint_secret === '' || $sig_header === '') {
    http_response_code(400);
    exit;
}

try {
    $event = \Stripe\Webhook::constructEvent($payload, $sig_header, $endpoint_secret);
} catch (\UnexpectedValueException | \Stripe\Exception\SignatureVerificationException $e) {
    stripe_debug_log('WEBHOOK_VERIFY_ERROR: ' . $e->getMessage() . ' | Payload: ' . substr($payload, 0, 1000));
    http_response_code(400);
    exit();
}

stripe_debug_log('WEBHOOK_EVENT: ' . $event->type);

if ($event->type == 'payment_intent.succeeded') {
    $paymentIntent = $event->data->object;
    $stripe_payment_id = $paymentIntent->id;
    $id_uzytkownika = (int) ($paymentIntent->metadata->id_uzytkownika ?? 0);
    $id_karnetu = (int) ($paymentIntent->metadata->id_karnetu ?? 0);

    if ($id_uzytkownika <= 0 || $id_karnetu <= 0) {
        http_response_code(200);
        exit();
    }

    try {
        mysqli_begin_transaction($mysqli);

        $stmt = mysqli_prepare($mysqli, "UPDATE platnosci SET status = 'sukces' WHERE stripe_payment_id = ?");
        if (!$stmt) {
            throw new Exception('Błąd przygotowania zapytania UPDATE platnosci: ' . mysqli_error($mysqli));
        }
        mysqli_stmt_bind_param($stmt, 's', $stripe_payment_id);
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_errno($stmt)) {
            throw new Exception('Błąd wykonania UPDATE platnosci: ' . mysqli_stmt_error($stmt));
        }

        app_audit_log(
            $mysqli,
            $id_uzytkownika,
            'update',
            'platnosci',
            $stripe_payment_id,
            json_encode(['status' => 'oczekujaca'], JSON_UNESCAPED_UNICODE),
            json_encode(['status' => 'sukces'], JSON_UNESCAPED_UNICODE)
        );

        mysqli_query($mysqli, "ALTER TABLE uzytkownicy_karnety ADD COLUMN IF NOT EXISTS data_poczatkowa DATETIME NULL, ADD COLUMN IF NOT EXISTS data_koncowa DATETIME NULL");

        $kStmt = mysqli_prepare($mysqli, "SELECT typ FROM karnety WHERE id_karnetu = ?");
        mysqli_stmt_bind_param($kStmt, 'i', $id_karnetu);
        mysqli_stmt_execute($kStmt);
        $kResult = mysqli_stmt_get_result($kStmt);
        $krow = mysqli_fetch_assoc($kResult);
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

        $checkStmt = mysqli_prepare($mysqli, 'SELECT COUNT(*) AS c FROM uzytkownicy_karnety WHERE id_uzytkownicy = ? AND id_karnety = ? AND data_koncowa > NOW()');
        if (!$checkStmt) {
            throw new Exception('Błąd przygotowania zapytania SELECT uzytkownicy_karnety: ' . mysqli_error($mysqli));
        }
        mysqli_stmt_bind_param($checkStmt, 'ii', $id_uzytkownika, $id_karnetu);
        mysqli_stmt_execute($checkStmt);
        $checkResult = mysqli_stmt_get_result($checkStmt);
        $checkRow = mysqli_fetch_assoc($checkResult);

        if (!(int) ($checkRow['c'] ?? 0)) {
            $stmt2 = mysqli_prepare($mysqli, "INSERT INTO uzytkownicy_karnety (id_uzytkownicy, id_karnety, data_poczatkowa, data_koncowa) VALUES (?, ?, ?, ?)");
            if (!$stmt2) {
                throw new Exception('Błąd przygotowania zapytania INSERT uzytkownicy_karnety: ' . mysqli_error($mysqli));
            }
            mysqli_stmt_bind_param($stmt2, 'iiss', $id_uzytkownika, $id_karnetu, $startStr, $endStr);
            mysqli_stmt_execute($stmt2);
            if (mysqli_stmt_errno($stmt2)) {
                throw new Exception('Błąd wykonania INSERT uzytkownicy_karnety: ' . mysqli_stmt_error($stmt2));
            }

            app_audit_log(
                $mysqli,
                $id_uzytkownika,
                'create',
                'uzytkownicy_karnety',
                null,
                null,
                json_encode(['id_karnetu' => $id_karnetu, 'data_poczatkowa' => $startStr, 'data_koncowa' => $endStr], JSON_UNESCAPED_UNICODE)
            );
        }

        mysqli_commit($mysqli);
    } catch (Exception $e) {
        mysqli_rollback($mysqli);
        error_log('Stripe webhook error: ' . $e->getMessage());
        http_response_code(500);
        exit();
    }
} elseif ($event->type == 'payment_intent.payment_failed') {
    $paymentIntent = $event->data->object;
        $failedUserId = (int) ($paymentIntent->metadata->id_uzytkownika ?? 0);
    $stmt = mysqli_prepare($mysqli, "UPDATE platnosci SET status = 'odrzucona' WHERE stripe_payment_id = ?");
    mysqli_stmt_bind_param($stmt, 's', $paymentIntent->id);
    mysqli_stmt_execute($stmt);

        app_audit_log(
            $mysqli,
            $failedUserId > 0 ? $failedUserId : 0,
            'update',
            'platnosci',
            $paymentIntent->id,
            json_encode(['status' => 'oczekujaca'], JSON_UNESCAPED_UNICODE),
            json_encode(['status' => 'odrzucona'], JSON_UNESCAPED_UNICODE)
        );
}

http_response_code(200);
?>