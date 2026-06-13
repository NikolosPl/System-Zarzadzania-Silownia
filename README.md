# 2025_26_PO_3P_Grupa2

Aplikacja webowa (PHP + MySQL) do obsługi siłowni:

- rejestracja i logowanie użytkowników,
- zarządzanie karnetami,
- płatności online przez Stripe,
- historia płatności i powiadomień,
- powiadomienia e-mail i SMS,
- widok rezerwacji zajęć,
- audit log zmian danych,
- panel administratora i panel klienta.

## Wymagania

- PHP 8.1+
- MySQL/MariaDB
- Composer
- Serwer lokalny (np. XAMPP)

## Szybki start

1. Zainstaluj zależności:
   ```bash
   composer install
   ```
2. Utwórz bazę danych `silownia` i zaimportuj schemat:
   - plik: `public/baza/silownia.sql`
3. Skonfiguruj zmienne środowiskowe (Stripe/Twilio/SMTP):
   - skopiuj `.env.example` do `.env`
   - uzupełnij własnymi danymi
4. Uruchom Apache + MySQL i otwórz aplikację przez serwer WWW.

## Konfiguracja

Domyślnie konfiguracja jest odczytywana z ENV (getenv / `$_ENV` / `$_SERVER`) w:

- `public/template/config/config.php`
- `public/template/config/audit_log.php`
- `public/template/config/mail.php`
- `public/template/config/sms.php`
- `public/template/config/rate_limit.php`

Plik `.env` jest ładowany automatycznie przez `public/template/config/env.php`.

Kluczowe zmienne:

- `STRIPE_SECRET_KEY`
- `STRIPE_PUBLISHABLE_KEY`
- `STRIPE_WEBHOOK_SECRET`
- `FORCE_HTTPS` (`1` na produkcji, `0` lokalnie)
- `SESSION_IDLE_TIMEOUT` (sekundy bezczynności, np. `1800`)
- `SESSION_ABSOLUTE_TIMEOUT` (maks. czas sesji, np. `43200`)
- `APP_TRUSTED_PROXIES` (lista zaufanych proxy dla `X-Forwarded-For`)
- `SMS_PROVIDER`
- `TWILIO_ACCOUNT_SID`
- `TWILIO_AUTH_TOKEN`
- `TWILIO_FROM_NUMBER`
- `SMTP_HOST`
- `SMTP_PORT`
- `SMTP_USERNAME`
- `SMTP_PASSWORD`
- `SMTP_FROM_EMAIL`
- `SMTP_FROM_NAME`

## Struktura projektu

- `public/template/strony` - główna logika stron
- `public/template/config` - konfiguracja (DB, Stripe, SMS, CSRF, cookies)
- `public/baza/silownia.sql` - struktura i dane testowe bazy
- `docs/project` - wymagania i dokumentacja funkcjonalna
- `docs/reports` - raport projektu

## Bezpieczeństwo

- Nie commituj pliku `.env`.
- Nie przechowuj kluczy i haseł produkcyjnych bezpośrednio w kodzie.
- W środowisku produkcyjnym ustaw silne dane dostępowe i HTTPS.
- Logowanie i rejestracja są objęte CSRF i rate limitingiem.
- Endpointy Stripe mają ograniczenie metod, limity prób i dodatkowe walidacje.

## Licencja

Projekt jest udostępniony na licencji MIT. Szczegóły są w pliku `LICENSE`.
