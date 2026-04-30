<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script can only be run from the command line.\n";
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';

$failures = [];

function phase5_pass(string $message): void
{
    echo 'PASS: ' . $message . PHP_EOL;
}

function phase5_fail(array &$failures, string $message): void
{
    $failures[] = $message;
    echo 'FAIL: ' . $message . PHP_EOL;
}

try {
    $pdo = db();
    phase5_pass('Database connection available');

    foreach (['licenses', 'license_activations', 'audit_logs', 'rate_limits'] as $table) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = :table_name'
        );
        $stmt->execute([':table_name' => $table]);
        if ((int)$stmt->fetchColumn() < 1) {
            phase5_fail($failures, 'Missing table: ' . $table);
        } else {
            phase5_pass('Found table: ' . $table);
        }
    }

    foreach ([
        'generate_license_key',
        'hash_license_key',
        'hash_device_fingerprint',
        'license_api_find_license_by_hash',
        'license_api_insert_activation',
        'license_api_active_activation_count',
        'license_api_decrement_activation_count',
        'sign_license_response',
    ] as $function) {
        if (!function_exists($function)) {
            phase5_fail($failures, 'Missing function: ' . $function);
        } else {
            phase5_pass('Loaded function: ' . $function);
        }
    }

    try {
        license_hash_secret();
        license_api_response_secret();
        license_api_device_hash_secret();
        phase5_pass('Required license API secrets are available or local fallback is active');
    } catch (Throwable $exception) {
        phase5_fail($failures, 'Required license API secret unavailable');
    }

    $licenseKey = generate_license_key();
    $licenseHash = hash_license_key($licenseKey);
    $deviceHash = hash_device_fingerprint('phase5-smoke-device');
    $secondDeviceHash = hash_device_fingerprint('phase5-smoke-second-device');

    if ($licenseHash === $licenseKey || strlen($licenseHash) !== 64 || strlen($deviceHash) !== 64 || $deviceHash === $secondDeviceHash) {
        phase5_fail($failures, 'Hashing behavior is invalid');
    } else {
        phase5_pass('License and device hashing behavior passed');
    }

    $signatureA = sign_license_response(['ok' => true, 'status' => 'valid', 'server_time' => '2026-01-01T00:00:00+00:00']);
    $signatureB = sign_license_response(['server_time' => '2026-01-01T00:00:00+00:00', 'status' => 'valid', 'ok' => true]);
    if ($signatureA === '' || $signatureA !== $signatureB) {
        phase5_fail($failures, 'Response signing is not deterministic');
    } else {
        phase5_pass('Response signing is deterministic');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "INSERT INTO licenses (license_key_hash, license_key_prefix, status, device_limit, activation_count, created_at, updated_at)
             VALUES (:license_hash, :prefix, 'active', 1, 0, UTC_TIMESTAMP(), UTC_TIMESTAMP())"
        );
        $stmt->execute([
            ':license_hash' => $licenseHash,
            ':prefix' => license_key_prefix($licenseKey),
        ]);
        $licenseId = (int)$pdo->lastInsertId();
        $license = license_api_find_license_by_hash($licenseHash);

        if ($license === null || (int)$license['id'] !== $licenseId) {
            phase5_fail($failures, 'License hash lookup failed');
        } elseif ((string)$license['license_key_hash'] === $licenseKey) {
            phase5_fail($failures, 'Raw license key appeared in storage');
        } else {
            phase5_pass('License hash lookup passed');
        }

        if (!license_api_license_is_usable($license)) {
            phase5_fail($failures, 'Fresh active license was not usable');
        } else {
            phase5_pass('License status/expiry check passed');
        }

        if (license_api_active_activation_count($licenseId) !== 0) {
            phase5_fail($failures, 'Initial activation count was not zero');
        }

        $activationId = license_api_insert_activation($licenseId, $deviceHash, 'Smoke test device');
        license_api_increment_activation_count($licenseId);
        $activation = license_api_find_activation($licenseId, $deviceHash);
        $licenseAfterActivation = license_api_find_license_by_hash($licenseHash);

        if ($activation === null || (string)$activation['status'] !== 'active' || (int)$licenseAfterActivation['activation_count'] !== 1) {
            phase5_fail($failures, 'Activation behavior failed');
        } else {
            phase5_pass('Activation behavior passed');
        }

        if (license_api_active_activation_count($licenseId) >= (int)$licenseAfterActivation['device_limit']) {
            phase5_pass('One-device limit enforcement check passed');
        } else {
            phase5_fail($failures, 'One-device limit enforcement check failed');
        }

        $secondActivation = license_api_find_activation($licenseId, $secondDeviceHash);
        if ($secondActivation !== null) {
            phase5_fail($failures, 'Unexpected second device activation found');
        }

        license_api_touch_activation($activationId, null);
        $verified = license_api_find_activation($licenseId, $deviceHash);
        if ($verified === null || (string)$verified['status'] !== 'active') {
            phase5_fail($failures, 'Verify behavior failed');
        } else {
            phase5_pass('Verify behavior passed');
        }

        license_api_set_activation_deactivated($activationId);
        license_api_decrement_activation_count($licenseId);
        $deactivated = license_api_find_activation($licenseId, $deviceHash);
        $licenseAfterDeactivate = license_api_find_license_by_hash($licenseHash);
        if ($deactivated === null || (string)$deactivated['status'] !== 'deactivated' || (int)$licenseAfterDeactivate['activation_count'] !== 0) {
            phase5_fail($failures, 'Deactivate behavior failed');
        } else {
            phase5_pass('Deactivate behavior passed');
        }

        if ((string)$deactivated['device_fingerprint_hash'] === 'phase5-smoke-device') {
            phase5_fail($failures, 'Raw device fingerprint appeared in storage');
        } else {
            phase5_pass('Device fingerprint storage stayed hashed');
        }

        $pdo->rollBack();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        phase5_fail($failures, 'Rollback API rule check failed: ' . $exception->getMessage());
    }
} catch (Throwable $exception) {
    phase5_fail($failures, 'Smoke test exception: ' . $exception->getMessage());
}

if ($failures !== []) {
    echo PHP_EOL . 'Phase 5 smoke test failed.' . PHP_EOL;
    exit(1);
}

echo PHP_EOL . 'Phase 5 smoke test passed.' . PHP_EOL;
