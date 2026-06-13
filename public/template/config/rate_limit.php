<?php

declare(strict_types=1);

if (defined('APP_RATE_LIMIT_LOADED')) {
    return;
}
define('APP_RATE_LIMIT_LOADED', true);

function app_client_ip(): string
{
    $remoteAddr = trim((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $forwarded = trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));

    if ($forwarded === '') {
        return $remoteAddr !== '' ? $remoteAddr : 'unknown';
    }

    $trustedProxies = array_filter(array_map('trim', explode(',', (string) (function_exists('app_env') ? app_env('APP_TRUSTED_PROXIES', '') : ''))));
    if ($remoteAddr !== '' && in_array($remoteAddr, $trustedProxies, true)) {
        foreach (explode(',', $forwarded) as $candidate) {
            $candidate = trim($candidate);
            if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                return $candidate;
            }
        }
    }

    return $remoteAddr !== '' ? $remoteAddr : 'unknown';
}

function app_rate_limit_ensure_db_table(mysqli $mysqli): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

    @mysqli_query($mysqli, "CREATE TABLE IF NOT EXISTS rate_limit_hits (
        id_hit BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        action_name VARCHAR(80) NOT NULL,
        client_ip VARCHAR(45) NOT NULL,
        hit_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id_hit),
        KEY idx_rate_limit_action_ip_time (action_name, client_ip, hit_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $ensured = true;
}

function app_rate_limit_enforce(string $action, int $maxRequests, int $windowSeconds): void
{
    global $mysqli;

    if (isset($mysqli) && $mysqli instanceof mysqli) {
        app_rate_limit_ensure_db_table($mysqli);

        $clientIp = app_client_ip();
        $cutoff = date('Y-m-d H:i:s', time() - $windowSeconds);

        $countStmt = mysqli_prepare(
            $mysqli,
            'SELECT COUNT(*) AS c, MIN(hit_time) AS oldest_hit FROM rate_limit_hits WHERE action_name = ? AND client_ip = ? AND hit_time >= ?'
        );

        if ($countStmt) {
            mysqli_stmt_bind_param($countStmt, 'sss', $action, $clientIp, $cutoff);
            mysqli_stmt_execute($countStmt);
            $countResult = mysqli_stmt_get_result($countStmt);
            $row = $countResult ? mysqli_fetch_assoc($countResult) : null;
            $count = (int) ($row['c'] ?? 0);

            if ($count >= $maxRequests) {
                $oldestHit = (string) ($row['oldest_hit'] ?? '');
                $retryAfter = $windowSeconds;
                if ($oldestHit !== '') {
                    $retryAfter = max(1, $windowSeconds - (time() - strtotime($oldestHit)));
                }

                header('Retry-After: ' . (string) $retryAfter);
                http_response_code(429);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => 'Zbyt wiele prob. Sprobuj ponownie pozniej.']);
                exit;
            }

            $insertStmt = mysqli_prepare($mysqli, 'INSERT INTO rate_limit_hits (action_name, client_ip) VALUES (?, ?)');
            if ($insertStmt) {
                mysqli_stmt_bind_param($insertStmt, 'ss', $action, $clientIp);
                mysqli_stmt_execute($insertStmt);
            }

            $cleanupStmt = mysqli_prepare($mysqli, 'DELETE FROM rate_limit_hits WHERE hit_time < ?');
            if ($cleanupStmt) {
                mysqli_stmt_bind_param($cleanupStmt, 's', $cutoff);
                mysqli_stmt_execute($cleanupStmt);
            }

            return;
        }
    }

    $storageDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'silownia_rate_limit';
    if (!is_dir($storageDir)) {
        @mkdir($storageDir, 0770, true);
    }

    $storageFile = $storageDir . DIRECTORY_SEPARATOR . hash('sha256', $action . '|' . app_client_ip()) . '.json';
    $now = time();
    $records = [];

    $fp = @fopen($storageFile, 'c+');
    if ($fp === false) {
        return;
    }

    if (@flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $records = $decoded;
            }
        }

        $records = array_values(array_filter($records, static function ($timestamp) use ($now, $windowSeconds): bool {
            return is_int($timestamp) && ($now - $timestamp) < $windowSeconds;
        }));

        if (count($records) >= $maxRequests) {
            $retryAfter = $windowSeconds - ($now - (int) $records[0]);
            if ($retryAfter < 1) {
                $retryAfter = 1;
            }

            header('Retry-After: ' . (string) $retryAfter);
            http_response_code(429);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Zbyt wiele prob. Sprobuj ponownie pozniej.']);
            @flock($fp, LOCK_UN);
            fclose($fp);
            exit;
        }

        $records[] = $now;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($records));
        fflush($fp);
        @flock($fp, LOCK_UN);
    }

    fclose($fp);
}
