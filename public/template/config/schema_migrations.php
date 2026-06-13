<?php

declare(strict_types=1);

function ensure_identity_column(mysqli $mysqli, string $table, string $column): void
{
    $tableEsc = '`' . str_replace('`', '', $table) . '`';
    $columnEsc = '`' . str_replace('`', '', $column) . '`';

    $colRes = mysqli_query($mysqli, "SHOW COLUMNS FROM {$tableEsc} LIKE '" . mysqli_real_escape_string($mysqli, $column) . "'");
    $col = $colRes ? mysqli_fetch_assoc($colRes) : null;
    if (!$col) {
        return;
    }

    $isAuto = stripos((string) ($col['Extra'] ?? ''), 'auto_increment') !== false;
    $isPri = (string) ($col['Key'] ?? '') === 'PRI';

    if ($isAuto && $isPri) {
        return;
    }

    $maxRes = mysqli_query($mysqli, "SELECT IFNULL(MAX({$columnEsc}),0) AS m FROM {$tableEsc}");
    $max = (int) ((($maxRes ? mysqli_fetch_assoc($maxRes) : [])['m']) ?? 0);
    mysqli_query($mysqli, "SET @next_id := {$max}");
    mysqli_query($mysqli, "UPDATE {$tableEsc} SET {$columnEsc} = (@next_id := @next_id + 1) WHERE {$columnEsc} IS NULL OR {$columnEsc} = 0");

    $dupRes = mysqli_query($mysqli, "SELECT {$columnEsc} AS idv, COUNT(*) AS c FROM {$tableEsc} GROUP BY {$columnEsc} HAVING COUNT(*) > 1");
    if ($dupRes) {
        while ($dup = mysqli_fetch_assoc($dupRes)) {
            $dupId = (int) ($dup['idv'] ?? 0);
            $dupCount = (int) ($dup['c'] ?? 0);
            for ($i = 1; $i < $dupCount; $i++) {
                mysqli_query($mysqli, "SET @next_id := (SELECT IFNULL(MAX({$columnEsc}),0) FROM {$tableEsc})");
                mysqli_query($mysqli, "UPDATE {$tableEsc} SET {$columnEsc} = (@next_id := @next_id + 1) WHERE {$columnEsc} = {$dupId} LIMIT 1");
            }
        }
    }

    if (!$isPri) {
        @mysqli_query($mysqli, "ALTER TABLE {$tableEsc} ADD PRIMARY KEY ({$columnEsc})");
    }

    if (!$isAuto) {
        @mysqli_query($mysqli, "ALTER TABLE {$tableEsc} MODIFY {$columnEsc} INT(11) NOT NULL AUTO_INCREMENT");
    }
}
