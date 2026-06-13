<?php
/**
 * cookies.php
 * ----------------------------------------------------------------------------
 * Moduł odpowiedzialny za bezpieczną konfigurację oraz inicjalizację sesji
 * (ciasteczek sesyjnych) w aplikacji "Siłownia".
 *
 * Realizuje wymagania funkcjonalności "Budowa ciasteczek":
 *   - ciasteczko sesyjne (znika po zamknięciu przeglądarki),
 *   - flagi HttpOnly, Secure, SameSite=Lax,
 *   - regeneracja ID sesji po logowaniu (ochrona przed Session Fixation),
 *   - token CSRF generowany na początku sesji,
 *   - brak ciasteczek śledzących/reklamowych.
 *
 * Plik powinien być dołączony PRZED jakimkolwiek wywołaniem session_start()
 * lub wysłaniem nagłówków HTTP (najlepiej na samym początku config.php).
 *
 * Autor: Maja Olejnik
 * Projekt: 2025_26_PO_3P_Grupa2
 * ----------------------------------------------------------------------------
 */

declare(strict_types=1);

// Zabezpieczenie przed wielokrotnym dołączeniem
if (defined('COOKIES_INITIALIZED')) {
    return;
}
define('COOKIES_INITIALIZED', true);

/**
 * Wykrywa, czy żądanie zostało wykonane po HTTPS.
 * Uwzględnia również przypadek, gdy aplikacja działa za reverse proxy
 * (np. nginx, Cloudflare), które dodaje nagłówek X-Forwarded-Proto.
 */
function cookies_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (
        !empty($_SERVER['HTTP_X_FORWARDED_PROTO'])
        && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https'
    ) {
        return true;
    }
    if (!empty($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    return false;
}

/**
 * Konfiguruje parametry ciasteczek sesyjnych zgodnie z wymaganiami
 * bezpieczeństwa, a następnie uruchamia sesję.
 *
 * Funkcja musi zostać wywołana przed jakimkolwiek wyjściem do przeglądarki.
 *
 * @return void
 */
function cookies_start_secure_session(): void
{
    // Jeżeli sesja już istnieje, nic nie robimy (np. przy wielokrotnym include)
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = cookies_is_https();

    // --- 1. Konfiguracja runtime parametrów PHP dotyczących sesji ----------
    // Przechowuj ID sesji wyłącznie w ciasteczkach (nigdy w URL)
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    // Ścisła kontrola identyfikatora sesji – PHP odrzuci nieznane sesion_id
    ini_set('session.use_strict_mode', '1');

    // Wymuś bezpieczny generator ID sesji (kryptograficznie silny)
    // Poniższe ustawienia są deprecated w PHP 8.4+ (usunięte z session_start options)
    @ini_set('session.sid_length', '48');
    @ini_set('session.sid_bits_per_character', '6');

    // Standardowa nazwa sesji ukrywająca technologię backendową
    session_name('SILOWNIA_SESSION');

    // --- 2. Parametry samego ciasteczka sesyjnego --------------------------
    // lifetime = 0 => ciasteczko sesyjne (znika po zamknięciu przeglądarki).
    // To kluczowe dla wymagania "automatyczne wygasanie sesji"
    // oraz bezpieczeństwa na komputerach współdzielonych.
    $cookieParams = [
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',           // pusta = bieżąca domena (bez subdomen)
        'secure' => $isHttps,     // HTTPS-only gdy dostępne
        'httponly' => true,         // niedostępne dla JavaScript (anti-XSS)
        'samesite' => 'Lax',        // ochrona CSRF, dopuszcza top-level GET
    ];

    // PHP < 7.3 nie obsługiwało SameSite w tablicy – minimalne zabezpieczenie
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params($cookieParams);
    } else {
        session_set_cookie_params(
            $cookieParams['lifetime'],
            $cookieParams['path'] . '; samesite=' . $cookieParams['samesite'],
            $cookieParams['domain'],
            $cookieParams['secure'],
            $cookieParams['httponly']
        );
    }

    // --- 3. Start sesji ----------------------------------------------------
    session_start();

    // --- 3a. Timeout sesji -------------------------------------------------
    $idleTimeout = (int) app_env('SESSION_IDLE_TIMEOUT', '1800');
    $absoluteTimeout = (int) app_env('SESSION_ABSOLUTE_TIMEOUT', '43200');
    $nowTs = time();

    if (!isset($_SESSION['__created_at'])) {
        $_SESSION['__created_at'] = $nowTs;
    }

    if (!isset($_SESSION['__last_activity'])) {
        $_SESSION['__last_activity'] = $nowTs;
    }

    if (
        ($idleTimeout > 0 && ($nowTs - (int) $_SESSION['__last_activity']) > $idleTimeout)
        || ($absoluteTimeout > 0 && ($nowTs - (int) $_SESSION['__created_at']) > $absoluteTimeout)
    ) {
        cookies_destroy_session();
        session_start();
        $_SESSION['__created_at'] = $nowTs;
        $_SESSION['__last_activity'] = $nowTs;
    } else {
        $_SESSION['__last_activity'] = $nowTs;
    }

    // --- 4. Walidacja "tożsamości" przeglądarki (anti-hijack) --------------
    // Wiążemy sesję z User-Agentem. Jeżeli się zmieni między żądaniami,
    // traktujemy sesję jako skompromitowaną i niszczymy ją.
    $currentUaHash = isset($_SERVER['HTTP_USER_AGENT'])
        ? hash('sha256', (string) $_SERVER['HTTP_USER_AGENT'])
        : 'unknown';

    if (!isset($_SESSION['__ua_hash'])) {
        $_SESSION['__ua_hash'] = $currentUaHash;
    } elseif (!hash_equals($_SESSION['__ua_hash'], $currentUaHash)) {
        cookies_destroy_session();
        session_start(); // świeża, pusta sesja
        $_SESSION['__ua_hash'] = $currentUaHash;
    }

    // --- 5. Inicjalizacja tokenu CSRF --------------------------------------
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    // --- 6. Periodyczna regeneracja ID sesji (co 15 minut) -----------------
    // Zmniejsza okno czasowe dla ataków typu Session Fixation.
    if (!isset($_SESSION['__regenerated_at'])) {
        $_SESSION['__regenerated_at'] = time();
    } elseif (time() - $_SESSION['__regenerated_at'] > 900) {
        session_regenerate_id(true);
        $_SESSION['__regenerated_at'] = time();
    }
}

/**
 * Bezpieczne, kompletne wylogowanie użytkownika.
 * Czyści tablicę $_SESSION, niszczy sesję po stronie serwera oraz nadpisuje
 * ciasteczko sesyjne pustą wartością z datą w przeszłości.
 *
 * @return void
 */
function cookies_destroy_session(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Regeneruje identyfikator sesji – wywoływać po zmianie poziomu uprawnień
 * (np. tuż po pomyślnym logowaniu).
 *
 * @return void
 */
function cookies_regenerate_after_login(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        cookies_start_secure_session();
    }
    session_regenerate_id(true);
    $_SESSION['__regenerated_at'] = time();
}

// ===== AUTOSTART =============================================================
// Dołączenie pliku automatycznie startuje bezpieczną sesję.
// Dzięki temu wystarczy require_once('cookies.php') zamiast session_start().
cookies_start_secure_session();