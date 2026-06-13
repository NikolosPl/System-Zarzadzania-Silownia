-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 13, 2026 at 05:18 PM
-- Wersja serwera: 10.4.32-MariaDB
-- Wersja PHP: 8.2.12

SET SQL_MODE = "NO_ENGINE_SUBSTITUTION";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `silownia`
--

-- --------------------------------------------------------

--
-- Struktura tabeli dla tabeli `aktualnosci`
--

CREATE TABLE `aktualnosci` (
  `id_aktualnosci` int(11) NOT NULL,
  `tytul` varchar(50) DEFAULT NULL,
  `opis` varchar(255) DEFAULT NULL,
  `krotki_opis` varchar(100) DEFAULT NULL,
  `data_dodania` date DEFAULT NULL,
  `zdjecie` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktura tabeli dla tabeli `karnety`
--

CREATE TABLE `karnety` (
  `id_karnetu` int(11) NOT NULL,
  `typ` varchar(100) DEFAULT NULL,
  `cena` decimal(10,2) NOT NULL,
  `data_poczatkowa` date DEFAULT NULL,
  `data_koncowa` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `karnety`
--

INSERT INTO `karnety` (`id_karnetu`, `typ`, `cena`, `data_poczatkowa`, `data_koncowa`) VALUES
(1, 'Karnet Standard - 1 miesiąc', 99.00, NULL, NULL),
(2, 'Karnet Premium - 1 miesiąc', 149.00, NULL, NULL),
(3, 'Karnet Standard - 3 miesiące', 269.00, NULL, NULL),
(4, 'Karnet Premium - 3 miesiące', 399.00, NULL, NULL),
(5, 'Karnet Student', 79.00, NULL, NULL),
(6, 'Karnet Weekend', 59.00, NULL, NULL);

-- --------------------------------------------------------

--
-- Struktura tabeli dla tabeli `platnosci`
--

CREATE TABLE `platnosci` (
  `id_platnosci` int(11) NOT NULL,
  `id_uzytkownika` int(11) NOT NULL,
  `id_karnetu` int(11) NOT NULL,
  `stripe_payment_id` varchar(255) DEFAULT NULL,
  `kwota` decimal(10,2) NOT NULL,
  `waluta` varchar(3) DEFAULT 'PLN',
  `status` enum('oczekujaca','sukces','odrzucona') DEFAULT 'oczekujaca',
  `data_platnosci` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktura tabeli dla tabeli `powiadomienia`
--

CREATE TABLE `powiadomienia` (
  `id_powiadomienia` int(11) NOT NULL,
  `id_uzytkownika` int(11) DEFAULT NULL,
  `tytul` varchar(150) NOT NULL,
  `tresc` text NOT NULL,
  `status` enum('nowe','przeczytane','archiwum') NOT NULL DEFAULT 'nowe',
  `data_dodania` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktura tabeli dla tabeli `uzytkownicy`
--

CREATE TABLE `uzytkownicy` (
  `id_uzytkownika` int(11) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `numer_tel` varchar(20) DEFAULT NULL,
  `haslo` varchar(255) DEFAULT NULL,
  `data_utworzenia` date DEFAULT NULL,
  `rola` varchar(100) DEFAULT NULL,
  `imie` varchar(100) DEFAULT NULL,
  `nazwisko` varchar(100) DEFAULT NULL,
  `avatar_path` varchar(255) DEFAULT NULL,
  `notify_marketing` tinyint(1) NOT NULL DEFAULT 1,
  `notify_system` tinyint(1) NOT NULL DEFAULT 1,
  `notify_payment` tinyint(1) NOT NULL DEFAULT 1,
  `notify_email` tinyint(1) NOT NULL DEFAULT 1,
  `notify_sms` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktura tabeli dla tabeli `uzytkownicy_karnety`
--

CREATE TABLE `uzytkownicy_karnety` (
  `id_uzytkownicy` int(11) NOT NULL,
  `id_karnety` int(11) NOT NULL,
  `data_poczatkowa` datetime DEFAULT NULL,
  `data_koncowa` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktura tabeli dla tabeli `rezerwacje`
--

CREATE TABLE `rezerwacje` (
  `id_rezerwacji` int(11) NOT NULL,
  `id_uzytkownika` int(11) NOT NULL,
  `nazwa_rezerwacji` varchar(120) NOT NULL,
  `termin` datetime NOT NULL,
  `liczba_miejsc` int(11) NOT NULL DEFAULT 1,
  `status` enum('aktywna','anulowana','zrealizowana') NOT NULL DEFAULT 'aktywna',
  `uwagi` text DEFAULT NULL,
  `data_utworzenia` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktura tabeli dla tabeli `audit_log`
--

CREATE TABLE `audit_log` (
  `id_audytu` int(11) NOT NULL,
  `id_uzytkownika` int(11) DEFAULT NULL,
  `akcja` varchar(80) NOT NULL,
  `tabela_docelowa` varchar(80) NOT NULL,
  `rekord_id` varchar(64) DEFAULT NULL,
  `stare_dane` text DEFAULT NULL,
  `nowe_dane` text DEFAULT NULL,
  `adres_ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `data_zmiany` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktura tabeli dla tabeli `rate_limit_hits`
--

CREATE TABLE `rate_limit_hits` (
  `id_hit` bigint(20) unsigned NOT NULL,
  `action_name` varchar(80) NOT NULL,
  `client_ip` varchar(45) NOT NULL,
  `hit_time` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indeksy dla tabeli `aktualnosci`
--
ALTER TABLE `aktualnosci`
  ADD PRIMARY KEY (`id_aktualnosci`);

--
-- Indeksy dla tabeli `karnety`
--
ALTER TABLE `karnety`
  ADD PRIMARY KEY (`id_karnetu`);

--
-- Indeksy dla tabeli `platnosci`
--
ALTER TABLE `platnosci`
  ADD PRIMARY KEY (`id_platnosci`),
  ADD KEY `id_uzytkownika` (`id_uzytkownika`),
  ADD KEY `id_karnetu` (`id_karnetu`);

--
-- Indeksy dla tabeli `powiadomienia`
--
ALTER TABLE `powiadomienia`
  ADD PRIMARY KEY (`id_powiadomienia`),
  ADD KEY `id_uzytkownika` (`id_uzytkownika`);

--
-- Indeksy dla tabeli `uzytkownicy`
--
ALTER TABLE `uzytkownicy`
  ADD PRIMARY KEY (`id_uzytkownika`);

--
-- Indeksy dla tabeli `uzytkownicy_karnety`
--
ALTER TABLE `uzytkownicy_karnety`
  ADD PRIMARY KEY (`id_uzytkownicy`,`id_karnety`),
  ADD KEY `id_karnety` (`id_karnety`);

--
-- Indeksy dla tabeli `rezerwacje`
--
ALTER TABLE `rezerwacje`
  ADD PRIMARY KEY (`id_rezerwacji`),
  ADD KEY `id_uzytkownika` (`id_uzytkownika`);

--
-- Indeksy dla tabeli `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id_audytu`),
  ADD KEY `id_uzytkownika` (`id_uzytkownika`);

--
-- Indeksy dla tabeli `rate_limit_hits`
--
ALTER TABLE `rate_limit_hits`
  ADD PRIMARY KEY (`id_hit`),
  ADD KEY `idx_rate_limit_action_ip_time` (`action_name`,`client_ip`,`hit_time`);


--
-- AUTO_INCREMENT for table `aktualnosci`
--
ALTER TABLE `aktualnosci`
  MODIFY `id_aktualnosci` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `karnety`
--
ALTER TABLE `karnety`
  MODIFY `id_karnetu` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `platnosci`
--
ALTER TABLE `platnosci`
  MODIFY `id_platnosci` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `uzytkownicy`
--
ALTER TABLE `uzytkownicy`
  MODIFY `id_uzytkownika` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `powiadomienia`
--
ALTER TABLE `powiadomienia`
  MODIFY `id_powiadomienia` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `rezerwacje`
--
ALTER TABLE `rezerwacje`
  MODIFY `id_rezerwacji` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id_audytu` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rate_limit_hits`
--
ALTER TABLE `rate_limit_hits`
  MODIFY `id_hit` bigint(20) unsigned NOT NULL AUTO_INCREMENT;

ALTER TABLE `uzytkownicy`
  ADD COLUMN IF NOT EXISTS `avatar_path` varchar(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `notify_marketing` tinyint(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS `notify_system` tinyint(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS `notify_payment` tinyint(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS `notify_email` tinyint(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS `notify_sms` tinyint(1) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS `sms_powiadomienia_log` (
  `id_log` int(11) NOT NULL AUTO_INCREMENT,
  `id_uzytkownika` int(11) NOT NULL,
  `typ_powiadomienia` varchar(50) NOT NULL,
  `unikatowy_klucz` varchar(120) NOT NULL,
  `numer_tel` varchar(30) NOT NULL,
  `tresc` varchar(255) NOT NULL,
  `status` enum('wyslane','blad') NOT NULL DEFAULT 'wyslane',
  `blad_techniczny` varchar(255) DEFAULT NULL,
  `data_wysylki` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  UNIQUE KEY `uniq_sms_user_type_key` (`id_uzytkownika`,`typ_powiadomienia`,`unikatowy_klucz`),
  KEY `idx_sms_user_date` (`id_uzytkownika`,`data_wysylki`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Constraints for table `uzytkownicy_karnety`
--
ALTER TABLE `uzytkownicy_karnety`
  ADD CONSTRAINT `fk_uzytkownicy_karnety_uzytkownik` FOREIGN KEY (`id_uzytkownicy`) REFERENCES `uzytkownicy` (`id_uzytkownika`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_uzytkownicy_karnety_karnet` FOREIGN KEY (`id_karnety`) REFERENCES `karnety` (`id_karnetu`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `rezerwacje`
--
ALTER TABLE `rezerwacje`
  ADD CONSTRAINT `fk_rezerwacje_uzytkownik` FOREIGN KEY (`id_uzytkownika`) REFERENCES `uzytkownicy` (`id_uzytkownika`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `fk_audit_log_uzytkownik` FOREIGN KEY (`id_uzytkownika`) REFERENCES `uzytkownicy` (`id_uzytkownika`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `powiadomienia`
--
ALTER TABLE `powiadomienia`
  ADD CONSTRAINT `fk_powiadomienia_uzytkownik` FOREIGN KEY (`id_uzytkownika`) REFERENCES `uzytkownicy` (`id_uzytkownika`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `rate_limit_hits`
--

-- no foreign keys

--
-- Constraints for table `platnosci`
--
ALTER TABLE `platnosci`
  ADD CONSTRAINT `fk_platnosci_karnet` FOREIGN KEY (`id_karnetu`) REFERENCES `karnety` (`id_karnetu`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_platnosci_uzytkownik` FOREIGN KEY (`id_uzytkownika`) REFERENCES `uzytkownicy` (`id_uzytkownika`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `sms_powiadomienia_log`
--
ALTER TABLE `sms_powiadomienia_log`
  ADD CONSTRAINT `fk_sms_powiadomienia_log_uzytkownik` FOREIGN KEY (`id_uzytkownika`) REFERENCES `uzytkownicy` (`id_uzytkownika`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

CREATE TABLE IF NOT EXISTS `platnosci` (
  `id_platnosci` int(11) NOT NULL AUTO_INCREMENT,
  `id_uzytkownika` int(11) NOT NULL,
  `id_karnetu` int(11) NOT NULL,
  `stripe_payment_id` varchar(255) DEFAULT NULL,
  `kwota` decimal(10,2) NOT NULL,
  `waluta` varchar(3) DEFAULT 'PLN',
  `status` enum('oczekujaca','sukces','odrzucona') DEFAULT 'oczekujaca',
  `data_platnosci` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_platnosci`),
  KEY `id_uzytkownika` (`id_uzytkownika`),
  KEY `id_karnetu` (`id_karnetu`),
  CONSTRAINT `fk_platnosci_uzytkownik` FOREIGN KEY (`id_uzytkownika`) REFERENCES `uzytkownicy` (`id_uzytkownika`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_platnosci_karnet` FOREIGN KEY (`id_karnetu`) REFERENCES `karnety` (`id_karnetu`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
