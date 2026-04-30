<?php
declare(strict_types=1);

function sh_config(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $env = sh_load_env(BASE_PATH . '/.env');

    $config = [
        'app_name' => sh_env($env, 'APP_NAME', 'SentinelHunter'),
        'app_env' => sh_env($env, 'APP_ENV', 'local'),
        'app_debug' => sh_env_bool($env, 'APP_DEBUG', false),
        'app_url' => rtrim(sh_env($env, 'APP_URL', ''), '/'),
        'app_base_path' => sh_normalize_base_path(sh_env($env, 'APP_BASE_PATH', '')),
        'force_https' => sh_env_bool($env, 'APP_FORCE_HTTPS', false),
        'session_name' => sh_env($env, 'SESSION_NAME', 'sentinelhunter_session'),
        'license_hash_secret' => sh_env($env, 'LICENSE_HASH_SECRET', ''),
        'license_response_secret' => sh_env($env, 'LICENSE_RESPONSE_SECRET', ''),
        'device_hash_secret' => sh_env($env, 'DEVICE_HASH_SECRET', ''),
        'db' => [
            'host' => sh_env($env, 'DB_HOST', '127.0.0.1'),
            'port' => (int)sh_env($env, 'DB_PORT', '3306'),
            'database' => sh_env($env, 'DB_DATABASE', ''),
            'username' => sh_env($env, 'DB_USERNAME', ''),
            'password' => sh_env($env, 'DB_PASSWORD', ''),
            'charset' => sh_env($env, 'DB_CHARSET', 'utf8mb4'),
        ],
        'rate_limit' => [
            'contact' => [
                'max_attempts' => (int)sh_env($env, 'CONTACT_RATE_LIMIT_MAX', '5'),
                'window_seconds' => (int)sh_env($env, 'CONTACT_RATE_LIMIT_WINDOW', '900'),
            ],
        ],
    ];

    return $config;
}

function sh_load_env(string $path): array
{
    if (!is_file($path) || !is_readable($path)) {
        return [];
    }

    $values = [];
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return [];
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        if ($key === '') {
            continue;
        }

        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        $values[$key] = $value;
    }

    return $values;
}

function sh_env(array $env, string $key, string $default = ''): string
{
    $serverValue = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($serverValue !== false && $serverValue !== null) {
        return (string)$serverValue;
    }

    return array_key_exists($key, $env) ? (string)$env[$key] : $default;
}

function sh_env_bool(array $env, string $key, bool $default = false): bool
{
    $value = strtolower(trim(sh_env($env, $key, $default ? 'true' : 'false')));

    return in_array($value, ['1', 'true', 'yes', 'on'], true);
}

function sh_normalize_base_path(string $path): string
{
    $path = trim($path);
    if ($path === '' || $path === '/') {
        return '';
    }

    return '/' . trim($path, '/');
}
