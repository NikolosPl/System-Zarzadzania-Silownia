<?php
/**
 * csrf.php
 * ----------------------------------------------------------------------------
 * Helper do obsługi tokenów CSRF (Cross-Site Request Forgery).
 *
 * Token jest generowany w cookies.php przy starcie sesji i przechowywany
 * w $_SESSION['csrf_token']. Funkcje poniżej pozwalają go pobrać, wstawić
 * do formularza oraz zweryfikować przy odbiorze żądania POST.
 *
 * Wymaga wcześniejszego require_once('cookies.php').
 *
 * Autor: Maja Olejnik
 * Projekt: 2025_26_PO_3P_Grupa2
 * ----------------------------------------------------------------------------
 */

declare(strict_types=1);

if (defined('CSRF_LOADED')) {
    return;
}
define('CSRF_LOADED', true);

/**
 * Zwraca aktualny token CSRF z sesji.
 * Jeżeli z jakiegoś powodu nie istnieje – generuje nowy.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Zwraca gotowy do wstawienia do formularza znacznik <input type="hidden">.
 *
 * Użycie w pliku PHP/HTML:
 *   <form method="POST" action="...">
 *       <?= csrf_field() ?>
 *       ...
 *   </form>
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8')
        . '">';
}

/**
 * Zwraca znacznik <meta> z tokenem CSRF do wstawienia w <head>.
 * Przydatne dla zapytań AJAX (np. Stripe.js, fetch).
 *
 * Użycie:
 *   <head>
 *       <?= csrf_meta() ?>
 *   </head>
 *
 * A w JS:
 *   const token = document.querySelector('meta[name="csrf-token"]').content;
 */
function csrf_meta(): string
{
    return '<meta name="csrf-token" content="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8')
        . '">';
}

/**
 * Weryfikuje token przesłany w żądaniu (POST lub nagłówek X-CSRF-Token).
 *
 * Porównanie wykonywane jest funkcją hash_equals(), która jest odporna
 * na ataki czasowe (timing attacks).
 *
 * @return bool true gdy token jest poprawny, false w przeciwnym razie
 */
function csrf_verify(): bool
{
    if (empty($_SESSION['csrf_token'])) {
        return false;
    }

    // Token może przyjść w polu formularza...
    $submitted = $_POST['csrf_token'] ?? null;

    // ...lub w nagłówku HTTP (typowo dla zapytań AJAX/fetch).
    if ($submitted === null && isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $submitted = $_SERVER['HTTP_X_CSRF_TOKEN'];
    }

    if (!is_string($submitted) || $submitted === '') {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $submitted);
}

/**
 * Wymaga prawidłowego tokenu CSRF dla bieżącego żądania.
 * Jeżeli token jest niepoprawny, kończy działanie skryptu kodem 403.
 *
 * Użycie na początku skryptu obsługującego POST:
 *   if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 *       csrf_require();
 *       // ...dalsza logika...
 *   }
 */
function csrf_require(): void
{
    if (!csrf_verify()) {
        http_response_code(403);
        // Nie ujawniamy szczegółów – krótka informacja dla użytkownika
        exit('403 Forbidden – nieprawidłowy token CSRF. Odśwież stronę i spróbuj ponownie.');
    }
}