# Projekt: Projektowanie oprogramowania

## Wytyczne

### Role:
1. **User** - użytkownik systemu, który ma dostęp do panelu klienta, zakupu karnetu, historii płatności, powiadomień oraz widoku rezerwacji.
2. **Admin** - administrator systemu, który ma pełny dostęp do zarządzania użytkownikami, karnetami, powiadomieniami, płatnościami i stanem bazy.

### Baza danych:
System powinien posiadać co najmniej trzy tabele:
1. **Users** - tabela przechowująca informacje o użytkownikach (np. id, imię, nazwisko, email, rola).
2. **Memberships/Payments** - tabela lub zestaw tabel przechowujących informacje o karnetach i płatnościach.
3. **Transactions/Bookings** - tabela przechowująca informacje o płatnościach i rezerwacjach, powiązane z użytkownikiem.

### Operacje CRUD:
System powinien implementować co najmniej dwie operacje CRUD:
1. **Karnety** - możliwość tworzenia, odczytu, edytowania i usuwania karnetów przez administratora.
2. **Users** - możliwość zarządzania użytkownikami (podgląd, zmiana ról, edycja danych profilu).

### Funkcje systemu:
System powinien oferować co najmniej pięć funkcji, takich jak:
1. Rejestracja nowych użytkowników.
2. Logowanie użytkowników.
3. Przeglądanie listy karnetów.
4. Zakup karnetu i obsługa płatności online przez Stripe.
5. Zarządzanie użytkownikami i karnetami przez admina.
6. Podgląd historii płatności i powiadomień.
7. Logowanie zmian w tabeli audit_log.

### Logowanie zmian:
Każda zmiana w systemie (np. dodanie/edycja/usunięcie użytkownika lub produktu/usługi) powinna być logowana. Logi powinny zawierać informacje o:
- rodzaju zmiany,
- osobie, która dokonała zmiany,
- czasie zmiany.
W repozytorium logi zapisują się do tabeli `audit_log`.

### Bezpieczeństwo:
System powinien zapewniać podstawowe mechanizmy bezpieczeństwa, takie jak:
- **Szyfrowanie haseł** użytkowników.
- **Autoryzacja** i ograniczenie dostępu do funkcji administracyjnych.
- Ochrona przed atakami, takimi jak **SQL Injection** i **XSS**.

### Interfejs użytkownika (UI):
System powinien mieć widoki UI, które umożliwiają:
1. Rejestrację i logowanie użytkowników.
2. Przeglądanie karnetów i panelu klienta.
3. Dodawanie, edytowanie i usuwanie karnetów przez admina.
4. Zarządzanie kontami użytkowników przez admina.
5. Wyświetlanie transakcji, historii płatności i powiadomień użytkowników.
6. Widok rezerwacji zajęć jako osobna strona.

### Przykładowe ekrany:
1. **Strona rejestracji/logowania** - formularze do rejestracji i logowania użytkowników.
2. **Dashboard admina** - panel administracyjny z funkcjami zarządzania użytkownikami, karnetami i płatnościami.
3. **Strona przeglądania karnetów** - lista dostępnych karnetów dla użytkowników.
4. **Strona zarządzania karnetami** - formularze do dodawania, edytowania i usuwania karnetów.
5. **Strona historii transakcji/powiadomień** - widok historii zakupów i komunikatów użytkownika.
6. **Strona rezerwacji** - widok harmonogramu zajęć.