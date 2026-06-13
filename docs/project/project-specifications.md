# Specyfikacja Projektu: Aplikacja Webowa do zarządzania siłownią

**Wykonał**: Nikodem Hofman  
**Ostatnia modyfikacja**: 28.05.2026  
**Firma**: Software House Sp. z o.o., ul. Marszałkowska 40, Poznań

---

## Spis Treści

1. [Opis Produktu](#1-opis-produktu)
2. [Część Graficzna (Frontend)](#2-część-graficzna-frontend)
3. [Funkcjonalność Programu Komputerowego](#3-funkcjonalność-programu-komputerowego)
4. [Baza Technologiczna (Backend)](#4-baza-technologiczna-backend)
5. [Programowanie Obiektowe](#5-programowanie-obiektowe)
6. [Zasoby Pracownicze](#6-zasoby-pracownicze)
7. [Wsparcie dla Programistów](#7-wsparcie-dla-programistów)
8. [Procedury Koordynacyjne](#8-procedury-koordynacyjne)

---

## 1. Opis Produktu

Projekt zakłada stworzenie aplikacji webowej systemu zarządzania siłownią. Zalogowani użytkownicy mogą rejestrować się i logować do systemu, przeglądać karnety, kupować je online przez Stripe, zarządzać profilem i preferencjami powiadomień oraz śledzić historię płatności. Aplikacja obsługuje także powiadomienia e-mail i SMS, panel administratora, prosty widok rezerwacji oraz logowanie zmian w bazie danych.


## 2. Część Graficzna (Frontend)

- **Technologie frontendowe**:

  Wykorzystany zostanie HTML do stworzenia struktury strony, CSS jako stylizacja interfejsu oraz JavaScript do obsługi motywu, formularzy i wybranych wywołań AJAX.
  Interfejs jest realizowany jako klasyczne strony serwerowe PHP, bez frameworka React.
<img src="../assets/menu-desktop.png">

- **Interfejs użytkownika**:
  - Estetyczny, responsywny interfejs
  - Na stronie użytkownik będzie mógł zarządzać swoimi karnetami
  - Historia płatności użytkownika
  - Widok harmonogramu i rezerwacji zajęć
  <img src="../assets/panel-klienta.png">
  <hr>
  <img src="../assets/raporty-statystyki.png">

- **Interfejs administratora**:
  - Administrator może zarządzać karnetami i rolami użytkowników
  - Podgląd płatności, powiadomień i stanu bazy danych
  - Kontrola modułów administracyjnych i raportowych
  <img src="../assets/panel-admina.png">

## 3. Funkcjonalność Programu Komputerowego

**Tworzenie konta użytkownika i logowanie**
- Rejestracja nowego użytkownika w systemie.
- Logowanie użytkownika przy użyciu danych uwierzytelniających.
- Zapisywanie sesji użytkownika w celu utrzymania stanu zalogowania.
- Tymczasowe blokowanie logowania po wielu nieudanych próbach.

**Edytowanie konta użytkownika**
- Dodawanie lub zmiana zdjęcia profilowego.
- Zmiana nazwy użytkownika.
- Zmiana hasła do konta.
- Usunięcie konta użytkownika.
- Zakup karnetu.
- Przegląd historii płatności i aktywnych karnetów.

**Informacje użytkownika**
- Wyświetlanie poziomu karnetu.
- Przypomnienie o zbliżającym się wygaśnięciu karnetu.
- Wyświetlanie aktualnego statusu karnetu.
- Wyświetlanie historii transakcji i powiadomień.
- Widok rezerwacji zajęć jako osobna strona informacyjna.

## 4. Baza Technologiczna (Backend)

**Backend**
- Stworzenie backendu aplikacji w języku PHP.
- Obsługa logiki biznesowej związanej z kontami użytkowników, karnetami, płatnościami, powiadomieniami i rezerwacjami.
- Obsługa żądań wysyłanych z frontendu oraz odpowiedzi JSON dla wybranych endpointów Stripe i statusów płatności.

**Baza danych**
- Baza danych oparta na MySQL/MariaDB.
- Tabele przechowujące informacje o użytkownikach, karnetach, płatnościach, powiadomieniach, rezerwacjach, logach audytu i logach SMS.
- Relacje między tabelami zapewniają spójność danych, np. płatność i rezerwacja są powiązane z użytkownikiem.

<img src="../assets/baza.jpg" style="transform:rotate(-90deg); margin: auto;" width="1919px" height="873px">

**Komunikacja**
- Proste endpointy PHP i formularze serwerowe umożliwiające komunikację między frontendem a backendem.
- Operacje CRUD obejmują użytkowników, karnety i wybrane rekordy administracyjne.

## 5. Programowanie Obiektowe

Projekt wykorzystuje paradygmat programowania obiektowego (OOP) w warstwie backendowej aplikacji, zrealizowanej w języku PHP.

**Obiekty i klasy**:
- W aktualnym repozytorium logika jest realizowana głównie proceduralnie, w modułach PHP w katalogu `public/template`.
- Kluczowe obszary są wydzielone do plików konfiguracyjnych i stron, np. `config.php`, `rate_limit.php`, `mail.php`, `sms.php`, `webhook.php`.

**Interfejsy i struktura**:
- Logika dostępu do bazy danych jest oddzielona od widoków poprzez pliki z katalogu `config`.
- Komunikacja z bazą danych opiera się na `mysqli` i prepared statements.

**Zastosowanie OOP**:
- Projekt nie jest obecnie oparty na wydzielonych klasach domenowych.
- Struktura modułowa upraszcza utrzymanie i pozwala rozbudowywać aplikację bez przepisywania całego frontendu i back-endu.


## 6. Zasoby Pracownicze

**Menedżer Projektu**:
- Wiktoria Chojnacka - wiktoriachojnacka2023p@zsepoznan.pl

**Programiści**:
- Nikodem Hofman - nikodemhofman2023p@zsepoznan.pl
- Mateusz Łabenda - mateuszlabenda2023p@zsepoznan.pl
- Szymon Dominas - szymondominas2023p@zsepoznan.pl

## 7. Wsparcie dla Programistów

**Usługi zewnętrzne**:
- Projekt wykorzystuje wyłącznie darmowe narzędzia i technologie.
- Interfejs użytkownika został zaprojektowany samodzielnie przez zespół projektowy przy użyciu HTML, CSS oraz JavaScript.
- Do tworzenia prostych elementów graficznych i ikon wykorzystywane są darmowe narzędzia graficzne, takie jak GIMP lub Inkscape.
- Projekt nie korzysta z płatnych frameworków ani zewnętrznych bibliotek wymagających licencji komercyjnej.

**Hosting**:
- Na etapie realizacji projektu szkolnego aplikacja uruchamiana jest lokalnie z wykorzystaniem pakietu XAMPP (Apache, PHP, MySQL).
- Środowisko lokalne umożliwia testowanie funkcjonalności bez konieczności publikacji aplikacji w Internecie.
- W przypadku wdrożenia produkcyjnego aplikacja może zostać umieszczona na hostingu współdzielonym obsługującym PHP oraz bazę danych MySQL/MariaDB.

**Wsparcie techniczne i dokumentacja**:
- Projekt posiada dokumentację techniczną opisującą strukturę aplikacji, bazę danych oraz główne funkcjonalności systemu.
- Kod źródłowy przechowywany jest w repozytorium GitHub, co umożliwia kontrolę wersji i pracę zespołową.
- Wsparcie techniczne na etapie realizacji projektu zapewnia zespół projektowy oraz nauczyciel prowadzący zajęcia.

## 8. Procedury Koordynacyjne

**Koordynacja Kodu**:
  - Projekt realizowany jest zespołowo z wykorzystaniem systemu kontroli wersji Git oraz platformy GitHub.
  - Każdy członek zespołu odpowiada za wybrane moduły systemu, takie jak:
    - baza danych, 
    - moduł logowania i rejestracji,
    - panel administratora,
    - panel klienta,
    - menu aplikacji,
    - płatności online,
    - rezerwacja zajęć,
    - powiadomienia SMS,
    - historia płatności,
    - raporty i statystyki.
  - Postęp prac kontrolowany jest na bieżąco poprzez repozytorium GitHub (commity, historia zmian).
  - Zmiany w kodzie są wprowadzane w sposób uporządkowany, co pozwala uniknąć konfliktów i błędów.

**Komunikacja zespołu**:
 - Członkowie zespołu komunikują się za pośrednictwem grupy projektowej na platformie Discord.
 - Spotkania zespołu odbywają się w razie potrzeby, a terminy spotkań są ustalane i zatwierdzane przez menedżera projektu.
 - Discord wykorzystywany jest do omawiania postępów, problemów technicznych oraz planowania dalszych prac.

 **Zarządzanie zadaniami**:
 - Do zarządzania zadaniami projektowymi wykorzystywane są narzędzia GitHub Projects oraz Jira.
 - Zadania są przypisywane do poszczególnych członków zespołu wraz z określeniem terminów realizacji.
 - Status zadań jest regularnie aktualizowany, co umożliwia kontrolę postępu całego projektu.
