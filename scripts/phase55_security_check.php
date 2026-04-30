<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script can only be run from the command line.\n";
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';

$failures = [];

function phase55_pass(string $message): void
{
    echo 'PASS: ' . $message . PHP_EOL;
}

function phase55_fail(array &$failures, string $message): void
{
    $failures[] = $message;
    echo 'FAIL: ' . $message . PHP_EOL;
}

function phase55_file_exists(array &$failures, string $relativePath): void
{
    $path = BASE_PATH . '/' . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
    if (is_file($path)) {
        phase55_pass('Found file: ' . $relativePath);
        return;
    }

    phase55_fail($failures, 'Missing file: ' . $relativePath);
}

try {
    foreach ([
        '.htaccess',
        '.env.example',
        'README.md',
        'app/bootstrap.php',
        'app/config.php',
        'app/security_headers.php',
        'app/license_keys.php',
        'app/license_api.php',
        'public/api/.htaccess',
        'public/admin/.htaccess',
        'public/api/license/activate.php',
        'public/api/license/verify.php',
        'public/api/license/deactivate.php',
    ] as $file) {
        phase55_file_exists($failures, $file);
    }

    $functions = [
        'sh_config',
        'send_security_headers',
        'e',
        'rate_limit_attempt',
        'audit_log',
        'hash_license_key',
        'hash_device_fingerprint',
        'sign_license_response',
        'license_api_endpoint',
        'current_admin',
        'is_logged_in',
    ];

    foreach ($functions as $function) {
        if (function_exists($function)) {
            phase55_pass('Loaded function: ' . $function);
        } else {
            phase55_fail($failures, 'Missing function: ' . $function);
        }
    }

    $config = sh_config();
    foreach (['license_hash_secret', 'license_response_secret', 'device_hash_secret'] as $key) {
        $value = trim((string)($config[$key] ?? ''));
        if ($value !== '' || ($config['app_env'] ?? 'local') !== 'production') {
            phase55_pass('Config available for: ' . $key);
        } else {
            phase55_fail($failures, 'Production config missing: ' . $key);
        }
    }

    try {
        license_hash_secret();
        license_api_response_secret();
        license_api_device_hash_secret();
        phase55_pass('License API secrets resolve without disclosure');
    } catch (Throwable $exception) {
        phase55_fail($failures, 'License API secret resolution failed');
    }

    $example = file_get_contents(BASE_PATH . '/.env.example') ?: '';
    foreach (['LICENSE_HASH_SECRET', 'LICENSE_RESPONSE_SECRET', 'DEVICE_HASH_SECRET'] as $needle) {
        if (str_contains($example, $needle . '=')) {
            phase55_pass('.env.example documents ' . $needle);
        } else {
            phase55_fail($failures, '.env.example missing ' . $needle);
        }
    }

    $exampleSecretsLookReal = str_contains($example, 'ChangeThisPassword123!');
    foreach (preg_split('/\R/', $example) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if (!in_array($key, ['DB_PASSWORD', 'LICENSE_HASH_SECRET', 'LICENSE_RESPONSE_SECRET', 'DEVICE_HASH_SECRET'], true)) {
            continue;
        }

        if ($value !== '' && !str_contains($value, 'change_me') && !str_contains($value, 'replace') && !str_contains($value, 'your') && $value !== 'use-a-strong-secret') {
            $exampleSecretsLookReal = true;
        }
    }

    if ($exampleSecretsLookReal) {
        phase55_fail($failures, '.env.example appears to contain a real secret');
    } else {
        phase55_pass('.env.example contains placeholders only');
    }

    $rootHtaccess = file_get_contents(BASE_PATH . '/.htaccess') ?: '';
    foreach (['app', 'database', 'scripts', '.env', '.git'] as $protectedPath) {
        if (str_contains($rootHtaccess, $protectedPath)) {
            phase55_pass('Root .htaccess references private path: ' . $protectedPath);
        } else {
            phase55_fail($failures, 'Root .htaccess missing private path reference: ' . $protectedPath);
        }
    }

    $headersSource = file_get_contents(BASE_PATH . '/app/security_headers.php') ?: '';
    foreach ([
        'Content-Security-Policy',
        'X-Frame-Options: DENY',
        'X-Content-Type-Options: nosniff',
        'Referrer-Policy',
        'Permissions-Policy',
        'Strict-Transport-Security',
    ] as $headerNeedle) {
        if (str_contains($headersSource, $headerNeedle)) {
            phase55_pass('Security header configured: ' . $headerNeedle);
        } else {
            phase55_fail($failures, 'Security header missing: ' . $headerNeedle);
        }
    }

    $apiSource = file_get_contents(BASE_PATH . '/app/license_api.php') ?: '';
    foreach ([
        'REQUEST_METHOD',
        'application/json',
        'rate_limit_attempt',
        'audit_log',
        'hash_device_fingerprint',
        'sign_license_response',
    ] as $apiNeedle) {
        if (str_contains($apiSource, $apiNeedle)) {
            phase55_pass('License API includes: ' . $apiNeedle);
        } else {
            phase55_fail($failures, 'License API missing: ' . $apiNeedle);
        }
    }

    $pdo = db();
    phase55_pass('Database connection available');
    foreach ([
        'users',
        'admins',
        'plans',
        'orders',
        'licenses',
        'license_activations',
        'pilot_review_requests',
        'contact_messages',
        'audit_logs',
        'rate_limits',
    ] as $table) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = :table_name'
        );
        $stmt->execute([':table_name' => $table]);
        if ((int)$stmt->fetchColumn() > 0) {
            phase55_pass('Found table: ' . $table);
        } else {
            phase55_fail($failures, 'Missing table: ' . $table);
        }
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE status = 'active'");
    $stmt->execute();
    if ((int)$stmt->fetchColumn() > 0) {
        phase55_pass('At least one active admin exists');
    } else {
        phase55_fail($failures, 'No active admin found');
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM plans');
    $stmt->execute();
    if ((int)$stmt->fetchColumn() > 0) {
        phase55_pass('At least one plan exists');
    } else {
        phase55_fail($failures, 'No plan records found');
    }

    $licenseA = generate_license_key();
    $licenseB = generate_license_key();
    $hashA = hash_license_key($licenseA);
    $hashAAgain = hash_license_key($licenseA);
    $hashB = hash_license_key($licenseB);
    if ($hashA === $hashAAgain && $hashA !== $hashB && strlen($hashA) === 64) {
        phase55_pass('License key hashing works');
    } else {
        phase55_fail($failures, 'License key hashing failed');
    }

    $signature = sign_license_response(['ok' => true, 'status' => 'security_check', 'server_time' => '2026-01-01T00:00:00+00:00']);
    if (strlen($signature) === 64) {
        phase55_pass('License API response signing works');
    } else {
        phase55_fail($failures, 'License API response signing failed');
    }
} catch (Throwable $exception) {
    phase55_fail($failures, 'Security check exception: ' . $exception->getMessage());
}

if ($failures !== []) {
    echo PHP_EOL . 'Phase 5.5 security check failed.' . PHP_EOL;
    exit(1);
}

echo PHP_EOL . 'Phase 5.5 security check passed.' . PHP_EOL;
