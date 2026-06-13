# Arkusz Projektowania Funkcjonalności

| Sekcja                          | Szczegóły                                                                                       |
|---------------------------------|-------------------------------------------------------------------------------------------------|
| **Pracownik Nadzorujący Kontakt z Klientem** |                                                                                                 |
| Imię i Nazwisko                 |     Nikodem Hofman                                                                                            |
| Adres email                     |     niko2109h@gmail.com                                                                                           |
| **Opis Klienta**                |                                                                                                 |
| Nazwa Funkcjonalności           |      Płatności Online (Stripe Integration)                                                                                           |
| **Cel Funkcjonalności**         | Umożliwienie bezpiecznej i automatycznej obsługi płatności za zamówienia. Integracja ma na celu wyeliminowanie ręcznego księgowania wpłat oraz zapewnienie użytkownikom dostępu do nowoczesnych metod płatności (karty, portfele cyfrowe).                              |
| **Funkcjonalność**              | Proces rozpoczyna się od utworzenia PaymentIntent po stronie serwera PHP. Klient wybiera metodę płatności w interfejsie JS. Po autoryzacji, Stripe wysyła powiadomienie (Webhook) do skryptu PHP, który aktualizuje status w bazie MySQL i generuje potwierdzenie dla klienta.|
| **Opis Elementów Graficznych**  | Stripe Elements: Bezpieczny, osadzony formularz karty kredytowej/debetowej. UI: Przycisk „Zapłać” z dynamicznym loaderem. Komunikaty: Toast notifications w JavaScript informujące o sukcesie lub błędzie autoryzacji bez przeładowania strony.|
| **Opis Techniczny**             |                                                                                                 |
| Technologia Wykonania           | PHP po stronie serwera, JavaScript po stronie klienta, Stripe Elements dla formularza płatności oraz webhook PHP do obsługi statusów transakcji. |
| Zależności                      | Biblioteka Stripe, baza MySQL/MariaDB oraz skonfigurowane klucze `STRIPE_SECRET_KEY`, `STRIPE_PUBLISHABLE_KEY` i `STRIPE_WEBHOOK_SECRET`. |
| **Baza Danych**                 |                                                                                                 |
| Struktura Bazy Danych           | Tabela `platnosci` przechowuje `id_platnosci`, `id_uzytkownika`, `id_karnetu`, `stripe_payment_id`, `kwota`, `waluta`, `status` i `data_platnosci`. Dane są łączone z tabelami `karnety` oraz `uzytkownicy`. |
| **Testowanie**                  |                                                                                                 |
| Scenariusz Testowy              | Scenariusz: wykorzystanie kluczy testowych (`sk_test`, `pk_test`) oraz numerów kart testowych Stripe. Oczekiwany wynik: poprawne utworzenie `PaymentIntent`, zapis rekordu w `platnosci`, a po webhooku zmiana statusu na `sukces` lub `odrzucona`.                                                                  |
| **Bezpieczeństwo**              | PCI Compliance: wykorzystanie Stripe Elements sprawia, że dane kartowe nie trafiają bezpośrednio na serwer PHP. Webhook Signing: weryfikacja nagłówka `Stripe-Signature` potwierdza, że żądanie pochodzi od Stripe. SQL Injection: użycie prepared statements w PHP (`mysqli`).|
| **Przykładowe widoki**              | <img src="../../assets/platnosci-online.png"> |
                         