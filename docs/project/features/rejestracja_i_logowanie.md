# Arkusz Projektowania Funkcjonalności

| Sekcja                          | Szczegóły                                                                                       |
|---------------------------------|-------------------------------------------------------------------------------------------------|
| **Pracownik Nadzorujący Kontakt z Klientem** |                                                                                                 |
| Imię i Nazwisko                 |     Mateusz Łabenda                                                                                             |
| Adres email                     |     mati.labenda@gmail.com                                                                                      |
| **Opis Klienta**                |                                                                                                 |
| Nazwa Funkcjonalności           | Rejestracja i logowanie użytkowników                                                                                               |
| **Cel Funkcjonalności**         | Użytkownik może stworzyć konto oraz później zalogować się do panelu klienta. |
| **Funkcjonalność**              | Możliwość stworzenia konta za pomocą adresu e-mail, imienia, nazwiska i hasła oraz późniejszego logowania przy użyciu e-maila i hasła. Formularz działa po stronie serwera PHP. |
| **Opis Elementów Graficznych**  | Opis lub rysunki elementów graficznych                                                          |
| **Opis Techniczny**             |                                                                                                 |
| Technologia Wykonania           | HTML, CSS i PHP. |
| Zależności                      | MySQL/MariaDB, `mysqli`, `password_hash`, `password_verify`, CSRF i rate limiting. |
| **Baza Danych**                 |                                                                                                 |
| Struktura Bazy Danych           | Tabela `uzytkownicy` przechowuje pola `imie`, `nazwisko`, `email`, `haslo`, `rola` i dane kontaktowe. |
| **Testowanie**                  |                                                                                                 |
| Scenariusz Testowy              | Próba rejestracji z błędnymi danymi, sprawdzenie komunikatów walidacyjnych, a następnie poprawna rejestracja i logowanie. |
| **Bezpieczeństwo**              | Ochrona przed SQL Injection przez prepared statements, ochrona formularzy CSRF, hashowanie haseł i ograniczenie liczby prób logowania przez rate limiting. |
| **Przykładowe widoki**              | Przykładowe widoki aplikacji webowej ![To jest przykładowy obrazek](../../assets/logo.png)
                         |
