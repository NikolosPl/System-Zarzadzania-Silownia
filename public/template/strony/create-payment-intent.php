<?php
declare(strict_types=1);
require_once('../config/config.php');
require_once('../config/rate_limit.php');
require_once('../config/audit_log.php');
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

app_rate_limit_enforce('create_payment_intent', 20, 300);
csrf_require();

if (!isset($_SESSION['id_uzytkownika'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Musisz być zalogowany.']);
    exit;
}

$input = (array) json_decode(file_get_contents('php://input'), true);
$id_karnetu = (int) ($input['id_karnetu'] ?? 0);
$id_uzytkownika = $_SESSION['id_uzytkownika'];

if (!$id_karnetu) {
    http_response_code(400);
    echo json_encode(['error' => 'Nie wybrano karnetu.']);
    exit;
}

if (!defined('STRIPE_IS_CONFIGURED') || !STRIPE_IS_CONFIGURED) {
    http_response_code(500);
    echo json_encode(['error' => defined('STRIPE_CONFIG_ERROR') && STRIPE_CONFIG_ERROR !== '' ? STRIPE_CONFIG_ERROR : 'Błąd konfiguracji Stripe.']);
    exit;
}

try {
    $stmt = mysqli_prepare($mysqli, "SELECT cena FROM karnety WHERE id_karnetu = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id_karnetu);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $karnet = mysqli_fetch_assoc($result);

    if (!$karnet) {
        throw new Exception("Nie znaleziono karnetu.");
    }

    $kwota_gr = (int) ($karnet['cena'] * 100);

    $paymentIntent = \Stripe\PaymentIntent::create([
        'amount' => $kwota_gr,
        'currency' => 'pln',
        'automatic_payment_methods' => ['enabled' => true],
        'metadata' => [
            'id_uzytkownika' => $id_uzytkownika,
            'id_karnetu' => $id_karnetu
        ]
    ]);

    $stmt = mysqli_prepare($mysqli, "INSERT INTO platnosci (id_uzytkownika, id_karnetu, stripe_payment_id, kwota, status) VALUES (?, ?, ?, ?, 'oczekujaca')");
    $stripeId = $paymentIntent->id;
    $kwota = (float) $karnet['cena'];
    mysqli_stmt_bind_param($stmt, 'iisd', $id_uzytkownika, $id_karnetu, $stripeId, $kwota);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    app_audit_log(
        $mysqli,
        $id_uzytkownika,
        'create',
        'platnosci',
        $stripeId,
        null,
        json_encode(['id_karnetu' => $id_karnetu, 'kwota' => $kwota, 'status' => 'oczekujaca'], JSON_UNESCAPED_UNICODE)
    );

    // log creation for debugging
    stripe_debug_log("CREATE_INTENT user={$id_uzytkownika} karnet={$id_karnetu} intent={$stripeId}");

    echo json_encode([
        'clientSecret' => $paymentIntent->client_secret,
        'paymentIntentId' => $stripeId,
    ]);
} catch (Exception $e) {
    stripe_debug_log('CREATE_INTENT_ERROR: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Wystapil blad podczas tworzenia platnosci. Sprobuj ponownie za chwile.']);
}
?>
