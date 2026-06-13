<?php
require_once('../config/config.php');
require_once('../config/sms.php');

@mysqli_query($mysqli, "ALTER TABLE uzytkownicy ADD COLUMN IF NOT EXISTS notify_sms TINYINT(1) NOT NULL DEFAULT 0");
ensure_sms_log_table($mysqli);

$query = mysqli_query($mysqli, 'SELECT id_uzytkownika FROM uzytkownicy WHERE notify_sms = 1 AND numer_tel IS NOT NULL AND numer_tel <> ""');
if (!$query) {
    http_response_code(500);
    echo "Blad pobierania uzytkownikow.";
    exit;
}

$totalUsers = 0;
$totalSent = 0;
$totalFailed = 0;

while ($row = mysqli_fetch_assoc($query)) {
    $userId = (int)($row['id_uzytkownika'] ?? 0);
    if ($userId <= 0) {
        continue;
    }

    $totalUsers++;
    $result = maybe_send_membership_sms_notifications($mysqli, $userId);
    $totalSent += (int)($result['sent'] ?? 0);
    $totalFailed += (int)($result['failed'] ?? 0);
}

echo 'SMS_CRON users=' . $totalUsers . ' sent=' . $totalSent . ' failed=' . $totalFailed;

