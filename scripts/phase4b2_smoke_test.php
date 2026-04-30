<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script can only be run from the command line.\n";
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';

$failures = [];

function phase4b2_pass(string $message): void
{
    echo 'PASS: ' . $message . PHP_EOL;
}

function phase4b2_fail(array &$failures, string $message): void
{
    $failures[] = $message;
    echo 'FAIL: ' . $message . PHP_EOL;
}

try {
    $pdo = db();
    phase4b2_pass('Database connection available');

    foreach (['admins', 'users', 'plans', 'orders', 'licenses', 'license_activations', 'audit_logs'] as $table) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = :table_name'
        );
        $stmt->execute([':table_name' => $table]);
        if ((int)$stmt->fetchColumn() < 1) {
            phase4b2_fail($failures, 'Missing table: ' . $table);
        } else {
            phase4b2_pass('Found table: ' . $table);
        }
    }

    $stmt = $pdo->prepare("SELECT id FROM admins WHERE status = 'active' ORDER BY id ASC LIMIT 1");
    $stmt->execute();
    $activeAdminId = $stmt->fetchColumn();
    if ($activeAdminId === false) {
        phase4b2_fail($failures, 'No active admin account found');
    } else {
        phase4b2_pass('At least one active admin exists');
    }

    $functions = [
        'generate_license_key',
        'license_key_prefix',
        'hash_license_key',
        'mask_license_key_prefix',
        'admin_licenses_list',
        'admin_license_by_id',
        'admin_create_license',
        'admin_update_license',
        'admin_license_activation_by_id',
        'admin_update_activation_status',
    ];

    foreach ($functions as $function) {
        if (!function_exists($function)) {
            phase4b2_fail($failures, 'Missing function: ' . $function);
        } else {
            phase4b2_pass('Loaded function: ' . $function);
        }
    }

    $licenseKey = generate_license_key();
    if (preg_match('/^SH-[A-Z2-9]{5}-[A-Z2-9]{5}-[A-Z2-9]{5}-[A-Z2-9]{5}-[A-Z2-9]{5}$/', $licenseKey) !== 1) {
        phase4b2_fail($failures, 'Generated license key format is invalid');
    } else {
        phase4b2_pass('Generated license key format is valid');
    }

    $hashOne = hash_license_key($licenseKey);
    $hashTwo = hash_license_key($licenseKey);
    $otherHash = hash_license_key(generate_license_key());
    if ($hashOne !== $hashTwo || strlen($hashOne) !== 64 || $hashOne === $otherHash) {
        phase4b2_fail($failures, 'License hash behavior is invalid');
    } else {
        phase4b2_pass('License hash behavior is deterministic and distinct');
    }

    if ($activeAdminId !== false) {
        try {
            $pdo->beginTransaction();

            $created = admin_create_license([
                'user_id' => null,
                'order_id' => null,
                'plan_id' => null,
                'status' => 'active',
                'device_limit' => 1,
                'expires_at' => null,
            ], (int)$activeAdminId);

            $license = admin_license_by_id((int)$created['id']);
            if ($license === null) {
                phase4b2_fail($failures, 'Rollback license create did not return a license row');
            } elseif ((string)$license['license_key_hash'] === (string)$created['license_key']) {
                phase4b2_fail($failures, 'Raw license key appeared in stored hash field');
            } elseif ((string)$license['license_key_prefix'] !== license_key_prefix((string)$created['license_key'])) {
                phase4b2_fail($failures, 'Stored license prefix did not match generated key prefix');
            } else {
                phase4b2_pass('Rollback license create stored hash and prefix only');
            }

            $updateErrors = admin_update_license((int)$created['id'], [
                'status' => 'inactive',
                'device_limit' => 2,
                'expires_at' => null,
            ], (int)$activeAdminId);

            if ($updateErrors !== []) {
                phase4b2_fail($failures, 'Rollback license update returned validation errors');
            } else {
                phase4b2_pass('Rollback license update passed');
            }

            $deviceHash = hash('sha256', 'phase4b2-smoke-device');
            $activationStmt = $pdo->prepare(
                "INSERT INTO license_activations (license_id, device_fingerprint_hash, device_label, status, activated_at)
                 VALUES (:license_id, :device_hash, 'Smoke test device', 'active', UTC_TIMESTAMP())"
            );
            $activationStmt->execute([
                ':license_id' => (int)$created['id'],
                ':device_hash' => $deviceHash,
            ]);
            $activationId = (int)$pdo->lastInsertId();
            $pdo->prepare('UPDATE licenses SET activation_count = 1 WHERE id = :id')->execute([':id' => (int)$created['id']]);

            $resetErrors = admin_update_activation_status($activationId, 'reset', (int)$activeAdminId);
            $activation = admin_license_activation_by_id($activationId);
            $licenseAfterReset = admin_license_by_id((int)$created['id']);
            if ($resetErrors !== [] || $activation === null || (string)$activation['status'] !== 'reset' || (int)$licenseAfterReset['activation_count'] !== 0) {
                phase4b2_fail($failures, 'Rollback activation reset did not update expected fields');
            } else {
                phase4b2_pass('Rollback activation reset passed');
            }

            $pdo->rollBack();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            phase4b2_fail($failures, 'Rollback license management check failed: ' . $exception->getMessage());
        }
    }
} catch (Throwable $exception) {
    phase4b2_fail($failures, 'Smoke test exception: ' . $exception->getMessage());
}

if ($failures !== []) {
    echo PHP_EOL . 'Phase 4B-2 smoke test failed.' . PHP_EOL;
    exit(1);
}

echo PHP_EOL . 'Phase 4B-2 smoke test passed.' . PHP_EOL;
