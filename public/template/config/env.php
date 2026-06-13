<?php

if (defined('APP_ENV_HELPER_LOADED')) {
    return;
}
define('APP_ENV_HELPER_LOADED', true);

function app_load_env(?string $envPath = null): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }

    if ($envPath === null) {
        $envPath = __DIR__ . '/../../../.env';
    }

    if (!is_file($envPath) || !is_readable($envPath)) {
        $loaded = true;
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        $loaded = true;
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || $trimmed[0] === '#') {
            continue;
        }

        $parts = explode('=', $trimmed, 2);
        if (count($parts) !== 2) {
            continue;
        }

        $name = trim($parts[0]);
        $value = trim($parts[1]);
        if ($name === '') {
            continue;
        }

        if ((str_starts_with($value, '"') && str_ends_with($value, '"')) || (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
            $value = substr($value, 1, -1);
        }

        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
        putenv($name . '=' . $value);
    }

    $loaded = true;
}

function app_env(string $name, string $fallback = ''): string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        if (isset($_ENV[$name]) && $_ENV[$name] !== '') {
            $value = $_ENV[$name];
        } elseif (isset($_SERVER[$name]) && $_SERVER[$name] !== '') {
            $value = $_SERVER[$name];
        }
    }

    return $value !== false && $value !== '' ? (string)$value : $fallback;
}
