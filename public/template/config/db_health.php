<?php

declare(strict_types=1);

if (defined('DB_HEALTH_LOADED')) {
    return;
}
define('DB_HEALTH_LOADED', true);

require_once __DIR__ . '/schema_migrations.php';

function db_health_ident(string $name): string
{
    return '`' . str_replace('`', '', $name) . '`';
}

function db_health_table_exists(mysqli $mysqli, string $table): bool
{
    $stmt = mysqli_prepare($mysqli, 'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 's', $table);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return (bool) mysqli_fetch_row($result);
}

function db_health_column_info(mysqli $mysqli, string $table, string $column): ?array
{
    $result = mysqli_query($mysqli, 'SHOW COLUMNS FROM ' . db_health_ident($table) . " LIKE '" . mysqli_real_escape_string($mysqli, $column) . "'");

    return $result ? (mysqli_fetch_assoc($result) ?: null) : null;
}

function db_health_index_exists(mysqli $mysqli, string $table, string $indexName): bool
{
    $stmt = mysqli_prepare($mysqli, 'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'ss', $table, $indexName);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return (bool) mysqli_fetch_row($result);
}

function db_health_fk_exists(mysqli $mysqli, string $table, string $fkName): bool
{
    $stmt = mysqli_prepare($mysqli, "SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY' LIMIT 1");
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'ss', $table, $fkName);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return (bool) mysqli_fetch_row($result);
}

function db_health_exec(mysqli $mysqli, string $sql): bool
{
    return (bool) mysqli_query($mysqli, $sql);
}

function db_health_sql_default(mixed $default): string
{
    if ($default === null) {
        return '';
    }

    if (is_string($default) && stripos($default, 'current_timestamp') !== false) {
        return ' DEFAULT CURRENT_TIMESTAMP';
    }

    if (is_int($default) || is_float($default)) {
        return ' DEFAULT ' . (string) $default;
    }

    return " DEFAULT '" . str_replace("'", "''", (string) $default) . "'";
}

function db_health_column_sql(array $definition): string
{
    $sql = $definition['type'] . ' ' . $definition['null'];
    if (!empty($definition['extra'])) {
        $sql .= ' ' . $definition['extra'];
    }
    $sql .= db_health_sql_default($definition['default'] ?? null);

    return $sql;
}

function db_health_schema(): array
{
    return [
        'aktualnosci' => [
            'create' => "CREATE TABLE IF NOT EXISTS `aktualnosci` (
                `id_aktualnosci` int(11) NOT NULL,
                `tytul` varchar(50) DEFAULT NULL,
                `opis` varchar(255) DEFAULT NULL,
                `krotki_opis` varchar(100) DEFAULT NULL,
                `data_dodania` date DEFAULT NULL,
                `zdjecie` text NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            'columns' => [
                'id_aktualnosci' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => 'AUTO_INCREMENT', 'default' => null],
                'tytul' => ['type' => 'VARCHAR(50)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'opis' => ['type' => 'VARCHAR(255)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'krotki_opis' => ['type' => 'VARCHAR(100)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'data_dodania' => ['type' => 'DATE', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'zdjecie' => ['type' => 'TEXT', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
            ],
            'indexes' => [
                'PRIMARY' => 'ALTER TABLE `aktualnosci` ADD PRIMARY KEY (`id_aktualnosci`)',
            ],
            'foreignKeys' => [],
        ],
        'karnety' => [
            'create' => "CREATE TABLE IF NOT EXISTS `karnety` (
                `id_karnetu` int(11) NOT NULL,
                `typ` varchar(100) DEFAULT NULL,
                `cena` decimal(10,2) NOT NULL,
                `data_poczatkowa` date DEFAULT NULL,
                `data_koncowa` date DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            'columns' => [
                'id_karnetu' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => 'AUTO_INCREMENT', 'default' => null],
                'typ' => ['type' => 'VARCHAR(100)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'cena' => ['type' => 'DECIMAL(10,2)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'data_poczatkowa' => ['type' => 'DATE', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'data_koncowa' => ['type' => 'DATE', 'null' => 'NULL', 'extra' => '', 'default' => null],
            ],
            'indexes' => [
                'PRIMARY' => 'ALTER TABLE `karnety` ADD PRIMARY KEY (`id_karnetu`)',
            ],
            'foreignKeys' => [],
        ],
        'platnosci' => [
            'create' => "CREATE TABLE IF NOT EXISTS `platnosci` (
                `id_platnosci` int(11) NOT NULL,
                `id_uzytkownika` int(11) NOT NULL,
                `id_karnetu` int(11) NOT NULL,
                `stripe_payment_id` varchar(255) DEFAULT NULL,
                `kwota` decimal(10,2) NOT NULL,
                `waluta` varchar(3) DEFAULT 'PLN',
                `status` enum('oczekujaca','sukces','odrzucona') DEFAULT 'oczekujaca',
                `data_platnosci` datetime DEFAULT current_timestamp()
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            'columns' => [
                'id_platnosci' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => 'AUTO_INCREMENT', 'default' => null],
                'id_uzytkownika' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'id_karnetu' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'stripe_payment_id' => ['type' => 'VARCHAR(255)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'kwota' => ['type' => 'DECIMAL(10,2)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'waluta' => ['type' => 'VARCHAR(3)', 'null' => 'NULL', 'extra' => '', 'default' => 'PLN'],
                'status' => ['type' => "ENUM('oczekujaca','sukces','odrzucona')", 'null' => 'NULL', 'extra' => '', 'default' => 'oczekujaca'],
                'data_platnosci' => ['type' => 'DATETIME', 'null' => 'NULL', 'extra' => '', 'default' => 'CURRENT_TIMESTAMP'],
            ],
            'indexes' => [
                'PRIMARY' => 'ALTER TABLE `platnosci` ADD PRIMARY KEY (`id_platnosci`)',
                'id_uzytkownika' => 'ALTER TABLE `platnosci` ADD KEY `id_uzytkownika` (`id_uzytkownika`)',
                'id_karnetu' => 'ALTER TABLE `platnosci` ADD KEY `id_karnetu` (`id_karnetu`)',
            ],
            'foreignKeys' => [
                ['name' => 'fk_platnosci_uzytkownik', 'column' => 'id_uzytkownika', 'references' => '`uzytkownicy` (`id_uzytkownika`)', 'onDelete' => 'CASCADE', 'onUpdate' => 'CASCADE'],
                ['name' => 'fk_platnosci_karnet', 'column' => 'id_karnetu', 'references' => '`karnety` (`id_karnetu`)', 'onDelete' => 'CASCADE', 'onUpdate' => 'CASCADE'],
            ],
        ],
        'powiadomienia' => [
            'create' => "CREATE TABLE IF NOT EXISTS `powiadomienia` (
                `id_powiadomienia` int(11) NOT NULL,
                `id_uzytkownika` int(11) DEFAULT NULL,
                `tytul` varchar(150) NOT NULL,
                `tresc` text NOT NULL,
                `status` enum('nowe','przeczytane','archiwum') NOT NULL DEFAULT 'nowe',
                `data_dodania` datetime NOT NULL DEFAULT current_timestamp()
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            'columns' => [
                'id_powiadomienia' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => 'AUTO_INCREMENT', 'default' => null],
                'id_uzytkownika' => ['type' => 'INT(11)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'tytul' => ['type' => 'VARCHAR(150)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'tresc' => ['type' => 'TEXT', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'status' => ['type' => "ENUM('nowe','przeczytane','archiwum')", 'null' => 'NOT NULL', 'extra' => '', 'default' => 'nowe'],
                'data_dodania' => ['type' => 'DATETIME', 'null' => 'NOT NULL', 'extra' => '', 'default' => 'CURRENT_TIMESTAMP'],
            ],
            'indexes' => [
                'PRIMARY' => 'ALTER TABLE `powiadomienia` ADD PRIMARY KEY (`id_powiadomienia`)',
                'id_uzytkownika' => 'ALTER TABLE `powiadomienia` ADD KEY `id_uzytkownika` (`id_uzytkownika`)',
            ],
            'foreignKeys' => [
                ['name' => 'fk_powiadomienia_uzytkownik', 'column' => 'id_uzytkownika', 'references' => '`uzytkownicy` (`id_uzytkownika`)', 'onDelete' => 'SET NULL', 'onUpdate' => 'CASCADE'],
            ],
        ],
        'uzytkownicy' => [
            'create' => "CREATE TABLE IF NOT EXISTS `uzytkownicy` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            'columns' => [
                'id_uzytkownika' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => 'AUTO_INCREMENT', 'default' => null],
                'email' => ['type' => 'VARCHAR(100)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'numer_tel' => ['type' => 'VARCHAR(20)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'haslo' => ['type' => 'VARCHAR(255)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'data_utworzenia' => ['type' => 'DATE', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'rola' => ['type' => 'VARCHAR(100)', 'null' => 'NOT NULL', 'extra' => '', 'default' => 'klient'],
                'imie' => ['type' => 'VARCHAR(100)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'nazwisko' => ['type' => 'VARCHAR(100)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'avatar_path' => ['type' => 'VARCHAR(255)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'notify_marketing' => ['type' => 'TINYINT(1)', 'null' => 'NOT NULL', 'extra' => '', 'default' => 1],
                'notify_system' => ['type' => 'TINYINT(1)', 'null' => 'NOT NULL', 'extra' => '', 'default' => 1],
                'notify_payment' => ['type' => 'TINYINT(1)', 'null' => 'NOT NULL', 'extra' => '', 'default' => 1],
                'notify_email' => ['type' => 'TINYINT(1)', 'null' => 'NOT NULL', 'extra' => '', 'default' => 1],
                'notify_sms' => ['type' => 'TINYINT(1)', 'null' => 'NOT NULL', 'extra' => '', 'default' => 0],
            ],
            'indexes' => [
                'PRIMARY' => 'ALTER TABLE `uzytkownicy` ADD PRIMARY KEY (`id_uzytkownika`)',
            ],
            'foreignKeys' => [],
        ],
        'uzytkownicy_karnety' => [
            'create' => "CREATE TABLE IF NOT EXISTS `uzytkownicy_karnety` (
                `id_uzytkownicy` int(11) NOT NULL,
                `id_karnety` int(11) NOT NULL,
                `data_poczatkowa` datetime DEFAULT NULL,
                `data_koncowa` datetime DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            'columns' => [
                'id_uzytkownicy' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'id_karnety' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'data_poczatkowa' => ['type' => 'DATETIME', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'data_koncowa' => ['type' => 'DATETIME', 'null' => 'NULL', 'extra' => '', 'default' => null],
            ],
            'indexes' => [
                'PRIMARY' => 'ALTER TABLE `uzytkownicy_karnety` ADD PRIMARY KEY (`id_uzytkownicy`,`id_karnety`)',
                'id_karnety' => 'ALTER TABLE `uzytkownicy_karnety` ADD KEY `id_karnety` (`id_karnety`)',
            ],
            'foreignKeys' => [
                ['name' => 'fk_uzytkownicy_karnety_uzytkownik', 'column' => 'id_uzytkownicy', 'references' => '`uzytkownicy` (`id_uzytkownika`)', 'onDelete' => 'CASCADE', 'onUpdate' => 'CASCADE'],
                ['name' => 'fk_uzytkownicy_karnety_karnet', 'column' => 'id_karnety', 'references' => '`karnety` (`id_karnetu`)', 'onDelete' => 'CASCADE', 'onUpdate' => 'CASCADE'],
            ],
        ],
        'rezerwacje' => [
            'create' => "CREATE TABLE IF NOT EXISTS `rezerwacje` (
                `id_rezerwacji` int(11) NOT NULL,
                `id_uzytkownika` int(11) NOT NULL,
                `nazwa_rezerwacji` varchar(120) NOT NULL,
                `termin` datetime NOT NULL,
                `liczba_miejsc` int(11) NOT NULL DEFAULT 1,
                `status` enum('aktywna','anulowana','zrealizowana') NOT NULL DEFAULT 'aktywna',
                `uwagi` text DEFAULT NULL,
                `data_utworzenia` datetime NOT NULL DEFAULT current_timestamp()
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            'columns' => [
                'id_rezerwacji' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => 'AUTO_INCREMENT', 'default' => null],
                'id_uzytkownika' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'nazwa_rezerwacji' => ['type' => 'VARCHAR(120)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'termin' => ['type' => 'DATETIME', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'liczba_miejsc' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => '', 'default' => 1],
                'status' => ['type' => "ENUM('aktywna','anulowana','zrealizowana')", 'null' => 'NOT NULL', 'extra' => '', 'default' => 'aktywna'],
                'uwagi' => ['type' => 'TEXT', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'data_utworzenia' => ['type' => 'DATETIME', 'null' => 'NOT NULL', 'extra' => '', 'default' => 'CURRENT_TIMESTAMP'],
            ],
            'indexes' => [
                'PRIMARY' => 'ALTER TABLE `rezerwacje` ADD PRIMARY KEY (`id_rezerwacji`)',
                'id_uzytkownika' => 'ALTER TABLE `rezerwacje` ADD KEY `id_uzytkownika` (`id_uzytkownika`)',
            ],
            'foreignKeys' => [
                ['name' => 'fk_rezerwacje_uzytkownik', 'column' => 'id_uzytkownika', 'references' => '`uzytkownicy` (`id_uzytkownika`)', 'onDelete' => 'CASCADE', 'onUpdate' => 'CASCADE'],
            ],
        ],
        'audit_log' => [
            'create' => "CREATE TABLE IF NOT EXISTS `audit_log` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            'columns' => [
                'id_audytu' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => 'AUTO_INCREMENT', 'default' => null],
                'id_uzytkownika' => ['type' => 'INT(11)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'akcja' => ['type' => 'VARCHAR(80)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'tabela_docelowa' => ['type' => 'VARCHAR(80)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'rekord_id' => ['type' => 'VARCHAR(64)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'stare_dane' => ['type' => 'TEXT', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'nowe_dane' => ['type' => 'TEXT', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'adres_ip' => ['type' => 'VARCHAR(45)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'user_agent' => ['type' => 'VARCHAR(255)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'data_zmiany' => ['type' => 'DATETIME', 'null' => 'NOT NULL', 'extra' => '', 'default' => 'CURRENT_TIMESTAMP'],
            ],
            'indexes' => [
                'PRIMARY' => 'ALTER TABLE `audit_log` ADD PRIMARY KEY (`id_audytu`)',
                'id_uzytkownika' => 'ALTER TABLE `audit_log` ADD KEY `id_uzytkownika` (`id_uzytkownika`)',
            ],
            'foreignKeys' => [
                ['name' => 'fk_audit_log_uzytkownik', 'column' => 'id_uzytkownika', 'references' => '`uzytkownicy` (`id_uzytkownika`)', 'onDelete' => 'SET NULL', 'onUpdate' => 'CASCADE'],
            ],
        ],
        'rate_limit_hits' => [
            'create' => "CREATE TABLE IF NOT EXISTS `rate_limit_hits` (
                `id_hit` bigint(20) unsigned NOT NULL,
                `action_name` varchar(80) NOT NULL,
                `client_ip` varchar(45) NOT NULL,
                `hit_time` datetime NOT NULL DEFAULT current_timestamp()
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            'columns' => [
                'id_hit' => ['type' => 'BIGINT(20) UNSIGNED', 'null' => 'NOT NULL', 'extra' => 'AUTO_INCREMENT', 'default' => null],
                'action_name' => ['type' => 'VARCHAR(80)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'client_ip' => ['type' => 'VARCHAR(45)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'hit_time' => ['type' => 'DATETIME', 'null' => 'NOT NULL', 'extra' => '', 'default' => 'CURRENT_TIMESTAMP'],
            ],
            'indexes' => [
                'PRIMARY' => 'ALTER TABLE `rate_limit_hits` ADD PRIMARY KEY (`id_hit`)',
                'idx_rate_limit_action_ip_time' => 'ALTER TABLE `rate_limit_hits` ADD KEY `idx_rate_limit_action_ip_time` (`action_name`,`client_ip`,`hit_time`)',
            ],
            'foreignKeys' => [],
        ],
        'sms_powiadomienia_log' => [
            'create' => "CREATE TABLE IF NOT EXISTS `sms_powiadomienia_log` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            'columns' => [
                'id_log' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => 'AUTO_INCREMENT', 'default' => null],
                'id_uzytkownika' => ['type' => 'INT(11)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'typ_powiadomienia' => ['type' => 'VARCHAR(50)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'unikatowy_klucz' => ['type' => 'VARCHAR(120)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'numer_tel' => ['type' => 'VARCHAR(30)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'tresc' => ['type' => 'VARCHAR(255)', 'null' => 'NOT NULL', 'extra' => '', 'default' => null],
                'status' => ['type' => "ENUM('wyslane','blad')", 'null' => 'NOT NULL', 'extra' => '', 'default' => 'wyslane'],
                'blad_techniczny' => ['type' => 'VARCHAR(255)', 'null' => 'NULL', 'extra' => '', 'default' => null],
                'data_wysylki' => ['type' => 'DATETIME', 'null' => 'NOT NULL', 'extra' => '', 'default' => 'CURRENT_TIMESTAMP'],
            ],
            'indexes' => [
                'PRIMARY' => 'ALTER TABLE `sms_powiadomienia_log` ADD PRIMARY KEY (`id_log`)',
                'uniq_sms_user_type_key' => 'ALTER TABLE `sms_powiadomienia_log` ADD UNIQUE KEY `uniq_sms_user_type_key` (`id_uzytkownika`,`typ_powiadomienia`,`unikatowy_klucz`)',
                'idx_sms_user_date' => 'ALTER TABLE `sms_powiadomienia_log` ADD KEY `idx_sms_user_date` (`id_uzytkownika`,`data_wysylki`)',
            ],
            'foreignKeys' => [
                ['name' => 'fk_sms_powiadomienia_log_uzytkownik', 'column' => 'id_uzytkownika', 'references' => '`uzytkownicy` (`id_uzytkownika`)', 'onDelete' => 'CASCADE', 'onUpdate' => 'CASCADE'],
            ],
        ],
    ];
}

function db_health_ensure_tables(mysqli $mysqli): void
{
    foreach (db_health_schema() as $tableName => $spec) {
        if (!db_health_table_exists($mysqli, $tableName)) {
            db_health_exec($mysqli, $spec['create']);
        }
    }
}

function db_health_ensure_columns(mysqli $mysqli): void
{
    foreach (db_health_schema() as $tableName => $spec) {
        if (!db_health_table_exists($mysqli, $tableName)) {
            continue;
        }

        foreach ($spec['columns'] as $columnName => $definition) {
            $sql = 'ALTER TABLE ' . db_health_ident($tableName) . ' MODIFY ' . db_health_ident($columnName) . ' ' . db_health_column_sql($definition);
            if (db_health_column_info($mysqli, $tableName, $columnName) === null) {
                $sql = 'ALTER TABLE ' . db_health_ident($tableName) . ' ADD COLUMN ' . db_health_ident($columnName) . ' ' . db_health_column_sql($definition);
            }

            db_health_exec($mysqli, $sql);
        }
    }
}

function db_health_normalize_data(mysqli $mysqli): void
{
    if (db_health_table_exists($mysqli, 'uzytkownicy')) {
        db_health_exec($mysqli, "UPDATE `uzytkownicy` SET `rola` = 'klient' WHERE `rola` IS NULL OR TRIM(`rola`) = ''");
        db_health_exec($mysqli, "UPDATE `uzytkownicy` SET `notify_marketing` = COALESCE(`notify_marketing`, 1), `notify_system` = COALESCE(`notify_system`, 1), `notify_payment` = COALESCE(`notify_payment`, 1), `notify_email` = COALESCE(`notify_email`, 1), `notify_sms` = COALESCE(`notify_sms`, 0)");
    }

    if (db_health_table_exists($mysqli, 'aktualnosci')) {
        db_health_exec($mysqli, "UPDATE `aktualnosci` SET `zdjecie` = '' WHERE `zdjecie` IS NULL");
    }

    if (db_health_table_exists($mysqli, 'karnety')) {
        db_health_exec($mysqli, "UPDATE `karnety` SET `typ` = COALESCE(`typ`, ''), `cena` = COALESCE(`cena`, 0.00)");
    }

    if (db_health_table_exists($mysqli, 'platnosci')) {
        db_health_exec($mysqli, "UPDATE `platnosci` SET `status` = 'oczekujaca' WHERE `status` NOT IN ('oczekujaca','sukces','odrzucona') OR `status` IS NULL");
        db_health_exec($mysqli, "UPDATE `platnosci` SET `waluta` = 'PLN' WHERE `waluta` IS NULL OR TRIM(`waluta`) = ''");
        db_health_exec($mysqli, "UPDATE `platnosci` SET `stripe_payment_id` = NULL WHERE `stripe_payment_id` = ''");
    }

    if (db_health_table_exists($mysqli, 'powiadomienia')) {
        db_health_exec($mysqli, "UPDATE `powiadomienia` SET `status` = 'nowe' WHERE `status` NOT IN ('nowe','przeczytane','archiwum') OR `status` IS NULL");
    }

    if (db_health_table_exists($mysqli, 'sms_powiadomienia_log')) {
        db_health_exec($mysqli, "UPDATE `sms_powiadomienia_log` SET `status` = 'wyslane' WHERE `status` NOT IN ('wyslane','blad') OR `status` IS NULL");
    }
}

function db_health_remove_orphans(mysqli $mysqli): void
{
    if (db_health_table_exists($mysqli, 'platnosci') && db_health_table_exists($mysqli, 'uzytkownicy')) {
        db_health_exec($mysqli, 'DELETE p FROM ' . db_health_ident('platnosci') . ' p LEFT JOIN ' . db_health_ident('uzytkownicy') . ' u ON u.' . db_health_ident('id_uzytkownika') . ' = p.' . db_health_ident('id_uzytkownika') . ' WHERE u.' . db_health_ident('id_uzytkownika') . ' IS NULL');
    }

    if (db_health_table_exists($mysqli, 'platnosci') && db_health_table_exists($mysqli, 'karnety')) {
        db_health_exec($mysqli, 'DELETE p FROM ' . db_health_ident('platnosci') . ' p LEFT JOIN ' . db_health_ident('karnety') . ' k ON k.' . db_health_ident('id_karnetu') . ' = p.' . db_health_ident('id_karnetu') . ' WHERE k.' . db_health_ident('id_karnetu') . ' IS NULL');
    }

    if (db_health_table_exists($mysqli, 'uzytkownicy_karnety') && db_health_table_exists($mysqli, 'uzytkownicy')) {
        db_health_exec($mysqli, 'DELETE uk FROM ' . db_health_ident('uzytkownicy_karnety') . ' uk LEFT JOIN ' . db_health_ident('uzytkownicy') . ' u ON u.' . db_health_ident('id_uzytkownika') . ' = uk.' . db_health_ident('id_uzytkownicy') . ' WHERE u.' . db_health_ident('id_uzytkownika') . ' IS NULL');
    }

    if (db_health_table_exists($mysqli, 'uzytkownicy_karnety') && db_health_table_exists($mysqli, 'karnety')) {
        db_health_exec($mysqli, 'DELETE uk FROM ' . db_health_ident('uzytkownicy_karnety') . ' uk LEFT JOIN ' . db_health_ident('karnety') . ' k ON k.' . db_health_ident('id_karnetu') . ' = uk.' . db_health_ident('id_karnety') . ' WHERE k.' . db_health_ident('id_karnetu') . ' IS NULL');
    }

    if (db_health_table_exists($mysqli, 'powiadomienia') && db_health_table_exists($mysqli, 'uzytkownicy')) {
        db_health_exec($mysqli, 'UPDATE ' . db_health_ident('powiadomienia') . ' p LEFT JOIN ' . db_health_ident('uzytkownicy') . ' u ON u.' . db_health_ident('id_uzytkownika') . ' = p.' . db_health_ident('id_uzytkownika') . ' SET p.' . db_health_ident('id_uzytkownika') . ' = NULL WHERE p.' . db_health_ident('id_uzytkownika') . ' IS NOT NULL AND u.' . db_health_ident('id_uzytkownika') . ' IS NULL');
    }

    if (db_health_table_exists($mysqli, 'sms_powiadomienia_log') && db_health_table_exists($mysqli, 'uzytkownicy')) {
        db_health_exec($mysqli, 'DELETE s FROM ' . db_health_ident('sms_powiadomienia_log') . ' s LEFT JOIN ' . db_health_ident('uzytkownicy') . ' u ON u.' . db_health_ident('id_uzytkownika') . ' = s.' . db_health_ident('id_uzytkownika') . ' WHERE u.' . db_health_ident('id_uzytkownika') . ' IS NULL');
    }
}

function db_health_ensure_indexes_and_fks(mysqli $mysqli): void
{
    foreach (db_health_schema() as $tableName => $spec) {
        foreach ($spec['indexes'] as $indexName => $sql) {
            if (!db_health_table_exists($mysqli, $tableName) || db_health_index_exists($mysqli, $tableName, $indexName)) {
                continue;
            }

            db_health_exec($mysqli, $sql);
        }

        foreach ($spec['foreignKeys'] as $fk) {
            if (!db_health_table_exists($mysqli, $tableName) || db_health_fk_exists($mysqli, $tableName, $fk['name'])) {
                continue;
            }

            db_health_exec($mysqli, 'ALTER TABLE ' . db_health_ident($tableName) . ' ADD CONSTRAINT ' . db_health_ident($fk['name']) . ' FOREIGN KEY (' . db_health_ident($fk['column']) . ') REFERENCES ' . $fk['references'] . ' ON DELETE ' . $fk['onDelete'] . ' ON UPDATE ' . $fk['onUpdate']);
        }
    }
}

function db_health_ensure_identity_columns(mysqli $mysqli): void
{
    if (db_health_table_exists($mysqli, 'aktualnosci')) {
        ensure_identity_column($mysqli, 'aktualnosci', 'id_aktualnosci');
    }
    if (db_health_table_exists($mysqli, 'karnety')) {
        ensure_identity_column($mysqli, 'karnety', 'id_karnetu');
    }
    if (db_health_table_exists($mysqli, 'platnosci')) {
        ensure_identity_column($mysqli, 'platnosci', 'id_platnosci');
    }
    if (db_health_table_exists($mysqli, 'powiadomienia')) {
        ensure_identity_column($mysqli, 'powiadomienia', 'id_powiadomienia');
    }
    if (db_health_table_exists($mysqli, 'uzytkownicy')) {
        ensure_identity_column($mysqli, 'uzytkownicy', 'id_uzytkownika');
    }
}

function db_health_repair(mysqli $mysqli): void
{
    db_health_exec($mysqli, 'SET FOREIGN_KEY_CHECKS=0');
    db_health_ensure_tables($mysqli);
    db_health_ensure_columns($mysqli);
    db_health_normalize_data($mysqli);
    db_health_remove_orphans($mysqli);
    db_health_ensure_identity_columns($mysqli);
    db_health_ensure_indexes_and_fks($mysqli);
    db_health_exec($mysqli, 'SET FOREIGN_KEY_CHECKS=1');
}

function db_health_collect(mysqli $mysqli): array
{
    $rows = [];
    $allHealthy = true;

    foreach (db_health_schema() as $tableName => $spec) {
        $exists = db_health_table_exists($mysqli, $tableName);
        $missingColumns = [];
        $wrongColumns = [];
        $missingIndexes = [];
        $missingForeignKeys = [];
        $notes = [];

        if (!$exists) {
            $notes[] = 'brak tabeli';
            $allHealthy = false;
        } else {
            foreach ($spec['columns'] as $columnName => $definition) {
                $info = db_health_column_info($mysqli, $tableName, $columnName);
                if ($info === null) {
                    $missingColumns[] = $columnName;
                    continue;
                }

                $type = strtolower(trim((string) ($info['Type'] ?? '')));
                $null = strtoupper(trim((string) ($info['Null'] ?? '')));
                $extra = strtoupper(trim((string) ($info['Extra'] ?? '')));
                $default = $info['Default'] ?? null;

                $expectedType = strtolower($definition['type']);
                $expectedNull = strtoupper($definition['null']) === 'NULL' ? 'YES' : 'NO';
                $expectedExtra = strtoupper($definition['extra'] ?? '');
                $expectedDefault = $definition['default'] ?? null;

                $defaultMatches = true;
                if ($expectedDefault === null) {
                    $defaultMatches = $default === null;
                } elseif (is_string($expectedDefault) && stripos($expectedDefault, 'current_timestamp') !== false) {
                    $defaultMatches = stripos((string) $default, 'CURRENT_TIMESTAMP') !== false;
                } else {
                    $defaultMatches = (string) $default === (string) $expectedDefault;
                }

                if ($type !== $expectedType || $null !== $expectedNull || $extra !== $expectedExtra || !$defaultMatches) {
                    $wrongColumns[] = $columnName;
                }
            }

            foreach ($spec['indexes'] as $indexName => $_sql) {
                if (!db_health_index_exists($mysqli, $tableName, $indexName)) {
                    $missingIndexes[] = $indexName;
                }
            }

            foreach ($spec['foreignKeys'] as $fk) {
                if (!db_health_fk_exists($mysqli, $tableName, $fk['name'])) {
                    $missingForeignKeys[] = $fk['name'];
                }
            }

            if ($tableName === 'platnosci') {
                $orphanUsers = (int) db_health_single($mysqli, 'SELECT COUNT(*) FROM `platnosci` p LEFT JOIN `uzytkownicy` u ON u.`id_uzytkownika` = p.`id_uzytkownika` WHERE u.`id_uzytkownika` IS NULL');
                $orphanKarnety = (int) db_health_single($mysqli, 'SELECT COUNT(*) FROM `platnosci` p LEFT JOIN `karnety` k ON k.`id_karnetu` = p.`id_karnetu` WHERE k.`id_karnetu` IS NULL');
                if ($orphanUsers > 0) {
                    $notes[] = 'osierocone płatności: użytkownicy=' . $orphanUsers;
                }
                if ($orphanKarnety > 0) {
                    $notes[] = 'osierocone płatności: karnety=' . $orphanKarnety;
                }
            }

            if ($tableName === 'uzytkownicy_karnety') {
                $orphanUsers = (int) db_health_single($mysqli, 'SELECT COUNT(*) FROM `uzytkownicy_karnety` uk LEFT JOIN `uzytkownicy` u ON u.`id_uzytkownika` = uk.`id_uzytkownicy` WHERE u.`id_uzytkownika` IS NULL');
                $orphanKarnety = (int) db_health_single($mysqli, 'SELECT COUNT(*) FROM `uzytkownicy_karnety` uk LEFT JOIN `karnety` k ON k.`id_karnetu` = uk.`id_karnety` WHERE k.`id_karnetu` IS NULL');
                if ($orphanUsers > 0) {
                    $notes[] = 'osierocone członkostwa: użytkownicy=' . $orphanUsers;
                }
                if ($orphanKarnety > 0) {
                    $notes[] = 'osierocone członkostwa: karnety=' . $orphanKarnety;
                }
            }

            if ($tableName === 'powiadomienia') {
                $orphanUsers = (int) db_health_single($mysqli, 'SELECT COUNT(*) FROM `powiadomienia` p LEFT JOIN `uzytkownicy` u ON u.`id_uzytkownika` = p.`id_uzytkownika` WHERE p.`id_uzytkownika` IS NOT NULL AND u.`id_uzytkownika` IS NULL');
                if ($orphanUsers > 0) {
                    $notes[] = 'osierocone powiadomienia: użytkownicy=' . $orphanUsers;
                }
            }

            if ($tableName === 'sms_powiadomienia_log') {
                $orphanUsers = (int) db_health_single($mysqli, 'SELECT COUNT(*) FROM `sms_powiadomienia_log` s LEFT JOIN `uzytkownicy` u ON u.`id_uzytkownika` = s.`id_uzytkownika` WHERE u.`id_uzytkownika` IS NULL');
                if ($orphanUsers > 0) {
                    $notes[] = 'osierocone logi SMS: użytkownicy=' . $orphanUsers;
                }
            }

            if (!empty($missingColumns) || !empty($wrongColumns) || !empty($missingIndexes) || !empty($missingForeignKeys) || !empty($notes)) {
                $allHealthy = false;
            }
        }

        $rows[] = [
            'table' => $tableName,
            'exists' => $exists,
            'missingColumns' => implode(', ', $missingColumns),
            'wrongColumns' => implode(', ', $wrongColumns),
            'missingIndexes' => implode(', ', $missingIndexes),
            'missingForeignKeys' => implode(', ', $missingForeignKeys),
            'notes' => implode(' | ', $notes),
            'healthy' => $exists && empty($missingColumns) && empty($wrongColumns) && empty($missingIndexes) && empty($missingForeignKeys) && empty($notes),
        ];
    }

    return [$rows, $allHealthy];
}

function db_health_single(mysqli $mysqli, string $sql): int
{
    $result = mysqli_query($mysqli, $sql);
    $row = $result ? mysqli_fetch_row($result) : null;

    return (int) ($row[0] ?? 0);
}
