# Arkusz Projektowania Funkcjonalności Historii Płatności

| Sekcja                          | Szczegóły                                                                                       |
|---------------------------------|-------------------------------------------------------------------------------------------------|
| **Pracownik Nadzorujący Kontakt z Klientem** |                                                                                                 |
| Imię i Nazwisko                 |       Wiktoria Chojnacka                                                                                          |
| Adres email                     |         wiktoriachojnacka2023p@zsepoznan.pl                                                                                        |
| **Opis Klienta**                |                                                                                                 |
| Nazwa Funkcjonalności           |         Historia płatności                                                                                        |
| **Cel Funkcjonalności**         | Historia płatności pozwala klientowi sprawdzić, jakie karnety kupił i ile za nie zapłacił. |
| **Funkcjonalność**              | Po zalogowaniu klient widzi w panelu listę płatności z datą zakupu, ceną, statusem i typem karnetu. |
| **Opis Elementów Graficznych**  | Panel historii płatności zawiera karty lub wiersze z tytułem karnetu, datą transakcji, ceną i statusem płatności. |
| **Opis Techniczny**             |                                                                                                 |
| Technologia Wykonania           | PHP do połączenia z bazą danych i wypisania historii, HTML do struktury strony oraz CSS do wyglądu aplikacji. |
| Zależności                      | Baza MySQL/MariaDB oraz dane zapisane przez moduł płatności Stripe. |
| **Baza Danych**                 |                                                                                                 |
| Struktura Bazy Danych           | Tabela `platnosci` zawiera `id_platnosci` jako klucz główny oraz `id_uzytkownika`, `id_karnetu`, `stripe_payment_id`, `kwota`, `waluta`, `status` i `data_platnosci`. |
| **Testowanie**                  |                                                                                                 |
| Scenariusz Testowy              | Wykonanie testowych płatności i sprawdzenie, czy pojawiają się w historii klienta wraz ze statusem i kwotą. |
| **Bezpieczeństwo**              | Dostęp do historii tylko dla zalogowanego użytkownika, przygotowane zapytania SQL oraz brak ujawniania danych kartowych w panelu. |
| **Przykładowe widoki**              |![To jest prototyp jak będzie wyglądać historia płatności w panelu klienta](../../assets/historia-platnosci.png)
                         