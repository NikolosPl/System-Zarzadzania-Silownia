<?php

declare(strict_types=1);

function app_audit_log(mysqli $mysqli, ?int $userId, string $action, string $tableName, ?string $recordId = null, ?string $oldData = null, ?string $newData = null): void
{
    $ipAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $userAgent = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

    $stmt = mysqli_prepare(
        $mysqli,
        'INSERT INTO audit_log (id_uzytkownika, akcja, tabela_docelowa, rekord_id, stare_dane, nowe_dane, adres_ip, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    if (!$stmt) {
        return;
    }

    mysqli_stmt_bind_param($stmt, 'isssssss', $userId, $action, $tableName, $recordId, $oldData, $newData, $ipAddress, $userAgent);
    mysqli_stmt_execute($stmt);
}
