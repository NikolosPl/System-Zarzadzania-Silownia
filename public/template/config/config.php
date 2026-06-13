<?php
require_once(__DIR__ . '/env.php');
app_load_env();
require_once(__DIR__ . '/cookies.php');
require_once(__DIR__ . '/csrf.php');
require_once(__DIR__ . '/security.php');
require_once('../../../vendor/autoload.php');

app_security_bootstrap();

function app_stripe_config_error_message(string $envPath, string $stripeSecretKey, string $stripePublishableKey): string
{
    $missingVars = [];

    if ($stripeSecretKey === '' || strpos($stripeSecretKey, 'TWÓJ_TAJNY_KLUCZ_STRIPE') !== false) {
        $missingVars[] = 'STRIPE_SECRET_KEY';
    }

    if ($stripePublishableKey === '' || strpos($stripePublishableKey, 'TWÓJ_PUBLICZNY_KLUCZ_STRIPE') !== false) {
        $missingVars[] = 'STRIPE_PUBLISHABLE_KEY';
    }

    if (!is_file($envPath) || !is_readable($envPath)) {
        return 'Nie znaleziono pliku .env w katalogu projektu. Dodaj go i uzupełnij zmienne STRIPE_SECRET_KEY oraz STRIPE_PUBLISHABLE_KEY.';
    }

    if (!empty($missingVars)) {
        return 'Plik .env nie zawiera wymaganych zmiennych Stripe: ' . implode(', ', $missingVars) . '.';
    }

    return 'Konfiguracja Stripe jest nieprawidłowa. Sprawdź wartości STRIPE_SECRET_KEY i STRIPE_PUBLISHABLE_KEY w pliku .env.';
}

function get_env_value(string $name, string $fallback = ''): string
{
    return app_env($name, $fallback);
}

$envPath = __DIR__ . '/../../../.env';
$stripeSecretKey = get_env_value('STRIPE_SECRET_KEY', '');
$stripePublishableKey = get_env_value('STRIPE_PUBLISHABLE_KEY', '');

$stripeConfigured = !empty($stripeSecretKey)
    && !empty($stripePublishableKey)
    && strpos($stripeSecretKey, 'TWÓJ_TAJNY_KLUCZ_STRIPE') === false
    && strpos($stripePublishableKey, 'TWÓJ_PUBLICZNY_KLUCZ_STRIPE') === false;

define('STRIPE_IS_CONFIGURED', $stripeConfigured);

if ($stripeConfigured) {
    \Stripe\Stripe::setApiKey($stripeSecretKey);
} else {
    $stripeConfigError = app_stripe_config_error_message($envPath, $stripeSecretKey, $stripePublishableKey);
    error_log($stripeConfigError);
}

define('STRIPE_PUBLISHABLE_KEY', $stripePublishableKey);

define('STRIPE_SECRET_KEY', $stripeSecretKey);

define('STRIPE_CONFIG_ERROR', $stripeConfigured ? '' : app_stripe_config_error_message($envPath, $stripeSecretKey, $stripePublishableKey));

define('STRIPE_WEBHOOK_SECRET', get_env_value('STRIPE_WEBHOOK_SECRET', ''));

$db_host = get_env_value('DB_HOST', 'localhost');
$db_name = get_env_value('DB_NAME', 'silownia');
$db_user = get_env_value('DB_USER', 'root');
$db_pass = get_env_value('DB_PASS', '');

$mysqli = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$mysqli) {
    die(json_encode(['error' => 'Błąd połączenia z bazą danych: ' . mysqli_connect_error()]));
}
// Ustalenie kodowania
mysqli_set_charset($mysqli, 'utf8mb4');

?>