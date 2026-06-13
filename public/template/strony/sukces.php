<?php
require_once('../config/config.php');
require_once('../config/mail.php');

if (!isset($_SESSION['id_uzytkownika'])) {
    header('Location: logowanie.php');
    exit;
}

$paymentIntentId = $_GET['payment_intent'] ?? null;
$paymentIntentClientSecret = $_GET['payment_intent_client_secret'] ?? null;
$statusMessage = 'Twoja płatność została zrealizowana pomyślnie. Dziękujemy za zakup karnetu.';
$statusType = 'success';

if (!$paymentIntentId && $paymentIntentClientSecret) {
    $parts = explode('_secret', $paymentIntentClientSecret, 2);
    $paymentIntentId = $parts[0] ?? null;
}

if ($paymentIntentId !== null && !preg_match('/^pi_[A-Za-z0-9]+$/', (string) $paymentIntentId)) {
    $statusMessage = 'Nieprawidłowy identyfikator płatności. Sprawdź historię płatności w panelu klienta.';
    $statusType = 'error';
    $paymentIntentId = null;
}

if ($paymentIntentId) {
    try {
        $paymentIntent = \Stripe\PaymentIntent::retrieve($paymentIntentId);
        $status = $paymentIntent->status ?? 'unknown';

        if ($status === 'succeeded') {
            $stmt = mysqli_prepare($mysqli, 'SELECT id_uzytkownika, id_karnetu, status FROM platnosci WHERE stripe_payment_id = ? LIMIT 1');
            mysqli_stmt_bind_param($stmt, 's', $paymentIntentId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $platnosc = mysqli_fetch_assoc($result);

            if ($platnosc && $platnosc['status'] !== 'sukces') {
                mysqli_begin_transaction($mysqli);

                try {
                    $updateStmt = mysqli_prepare($mysqli, "UPDATE platnosci SET status = 'sukces' WHERE stripe_payment_id = ?");
                    mysqli_stmt_bind_param($updateStmt, 's', $paymentIntentId);
                    mysqli_stmt_execute($updateStmt);

                    mysqli_query($mysqli, "ALTER TABLE uzytkownicy_karnety ADD COLUMN IF NOT EXISTS data_poczatkowa DATETIME NULL, ADD COLUMN IF NOT EXISTS data_koncowa DATETIME NULL");

                    $checkStmt = mysqli_prepare($mysqli, 'SELECT data_poczatkowa, data_koncowa FROM uzytkownicy_karnety WHERE id_uzytkownicy = ? AND id_karnety = ? AND data_koncowa > NOW() ORDER BY data_koncowa DESC LIMIT 1');
                    mysqli_stmt_bind_param($checkStmt, 'ii', $platnosc['id_uzytkownika'], $platnosc['id_karnetu']);
                    mysqli_stmt_execute($checkStmt);
                    $checkResult = mysqli_stmt_get_result($checkStmt);
                    $checkRow = mysqli_fetch_assoc($checkResult);

                    $membershipStart = null;
                    $membershipEnd = null;

                    if ($checkRow) {
                        $membershipStart = (string) ($checkRow['data_poczatkowa'] ?? '');
                        $membershipEnd = (string) ($checkRow['data_koncowa'] ?? '');
                    } else {
                        $kStmt = mysqli_prepare($mysqli, 'SELECT typ FROM karnety WHERE id_karnetu = ?');
                        mysqli_stmt_bind_param($kStmt, 'i', $platnosc['id_karnetu']);
                        mysqli_stmt_execute($kStmt);
                        $kResult = mysqli_stmt_get_result($kStmt);
                        $krow = mysqli_fetch_assoc($kResult) ?: [];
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

                        $membershipStart = $startDate->format('Y-m-d H:i:s');
                        $membershipEnd = $endDate->format('Y-m-d H:i:s');

                        $insertStmt = mysqli_prepare($mysqli, 'INSERT INTO uzytkownicy_karnety (id_uzytkownicy, id_karnety, data_poczatkowa, data_koncowa) VALUES (?, ?, ?, ?)');
                        mysqli_stmt_bind_param($insertStmt, 'iiss', $platnosc['id_uzytkownika'], $platnosc['id_karnetu'], $membershipStart, $membershipEnd);
                        mysqli_stmt_execute($insertStmt);
                    }

                    mysqli_commit($mysqli);

                    $emailParts = [
                        '<h2>Dziękujemy za zakup!</h2>',
                        '<p>Twój karnet został aktywowany.</p>',
                    ];
                    if ($membershipStart !== null && $membershipEnd !== null) {
                        $emailParts[] = '<p>Karnet aktywny od: <strong>' . htmlspecialchars($membershipStart, ENT_QUOTES, 'UTF-8') . '</strong></p>';
                        $emailParts[] = '<p>Karnet aktywny do: <strong>' . htmlspecialchars($membershipEnd, ENT_QUOTES, 'UTF-8') . '</strong></p>';
                    }
                    $emailParts[] = '<p>Pozdrawiamy,<br>Zespół Siłowni</p>';

                    send_user_email($mysqli, $platnosc['id_uzytkownika'], 'payment', 'Płatność przyjęta – karnet aktywny', implode("\n", $emailParts));
                } catch (Exception $e) {
                    mysqli_rollback($mysqli);
                    throw $e;
                }
            }

            $statusMessage = 'Twoja płatność została zrealizowana pomyślnie. Dziękujemy za zakup karnetu.';
            $statusType = 'success';
        } elseif ($status === 'processing' || $status === 'requires_capture') {
            $statusMessage = 'Płatność została zainicjowana, ale nadal jest w toku. Sprawdź historię płatności w panelu klienta.';
            $statusType = 'info';
        } elseif ($status === 'requires_action' || $status === 'requires_confirmation') {
            $statusMessage = 'Płatność wymaga dodatkowej autoryzacji. Dokończ potwierdzenie w aplikacji bankowej lub spróbuj ponownie.';
            $statusType = 'warning';
        } elseif ($status === 'requires_payment_method' || $status === 'canceled' || $status === 'failed') {
            $statusMessage = 'Płatność nie została zakończona. Sprawdź swoją metodę płatności i spróbuj ponownie.';
            $statusType = 'error';
        } else {
            $statusMessage = 'Nie można w tej chwili zweryfikować statusu płatności. Sprawdź historię płatności w panelu klienta.';
            $statusType = 'info';
        }
    } catch (Exception $e) {
        $statusMessage = 'Wystąpił błąd podczas weryfikacji statusu płatności. Spróbuj odświeżyć stronę lub wróć do panelu klienta.';
        $statusType = 'error';
    }
} else {
    $statusMessage = 'Brak informacji o ID płatności. Proszę sprawdź historię płatności w panelu klienta.';
    $statusType = 'info';
}
?>
<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <title>Płatność zakończona sukcesem</title>
    <link rel="stylesheet" href="../style/panel-klienta.css">
    <link rel="stylesheet" href="../style/platnosc.css">
    <link rel="stylesheet" href="../style/light-theme.css">
    <script src="../js/theme.js"></script>
    <style>
        h2, ul{
            font-size: 115%;
        }
    </style>
</head>

<body class="platnosc-page sukces-page">
    <div class="page platnosc-page sukces-page-wrapper">
        <main class="payment-main sukces-main">
            <section class="payment-container sukces-container status-<?= htmlspecialchars($statusType) ?>">
                <span class="status-pill">
                    <?= $statusType === 'success' ? 'Płatność potwierdzona' : ($statusType === 'error' ? 'Wymagana poprawka' : 'Status transakcji') ?>
                </span>

                <div class="status-icon" aria-hidden="true">
                    <?= $statusType === 'success' ? '✓' : ($statusType === 'error' ? '!' : 'i') ?>
                </div>

                <h1 class="status-title">
                    <?= $statusType === 'success' ? 'Dziękujemy! Karnet jest aktywowany.' : ($statusType === 'error' ? 'Nie udało się zakończyć płatności' : 'Sprawdzamy status płatności') ?>
                </h1>

                <p class="status-message" role="status" aria-live="polite" aria-atomic="true">
                    <?= htmlspecialchars($statusMessage) ?>
                </p>

                <?php if ($paymentIntentId): ?>
                    <p class="status-meta">ID transakcji: <strong><?= htmlspecialchars($paymentIntentId) ?></strong></p>
                <?php endif; ?>

                <div class="status-next-steps">
                    <h2>Co dalej?</h2>
                    <ul>
                        <?php if ($statusType === 'success'): ?>
                            <li>Przejdź do panelu klienta i sprawdź aktywny karnet.</li>
                            <li>W razie potrzeby możesz od razu kupić kolejny karnet.</li>
                            <li>Jeśli coś się nie zgadza, skontaktuj się z administratorem.</li>
                        <?php elseif ($statusType === 'error'): ?>
                            <li>Wróć do płatności i spróbuj ponownie z inną metodą.</li>
                            <li>Sprawdź limit na karcie lub autoryzację w aplikacji bankowej.</li>
                            <li>Jeśli problem się powtarza, skontaktuj się z administratorem.</li>
                        <?php else: ?>
                            <li>Poczekaj chwilę i sprawdź status ponownie w panelu klienta.</li>
                            <li>W razie opóźnień odśwież stronę za kilka minut.</li>
                            <li>Jeśli status się nie zmieni, skontaktuj się z administratorem.</li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="status-actions">
                    <a class="btn btn-green" href="panel-klienta.php">Przejdź do panelu klienta</a>
                    <a class="btn btn-outline" href="platnosc.php">Kup kolejny karnet</a>
                </div>
            </section>
        </main>
    </div>
</body>

</html>