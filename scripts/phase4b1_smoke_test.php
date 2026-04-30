<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script can only be run from the command line.\n";
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';

$failures = [];

function phase4b1_pass(string $message): void
{
    echo 'PASS: ' . $message . PHP_EOL;
}

function phase4b1_fail(array &$failures, string $message): void
{
    $failures[] = $message;
    echo 'FAIL: ' . $message . PHP_EOL;
}

try {
    $pdo = db();
    phase4b1_pass('Database connection available');

    $tables = [
        'admins',
        'users',
        'plans',
        'orders',
        'pilot_review_requests',
        'contact_messages',
        'audit_logs',
    ];

    foreach ($tables as $table) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = :table_name'
        );
        $stmt->execute([':table_name' => $table]);
        if ((int)$stmt->fetchColumn() < 1) {
            phase4b1_fail($failures, 'Missing table: ' . $table);
        } else {
            phase4b1_pass('Found table: ' . $table);
        }
    }

    $stmt = $pdo->prepare("SELECT id FROM admins WHERE status = 'active' ORDER BY id ASC LIMIT 1");
    $stmt->execute();
    $activeAdminId = $stmt->fetchColumn();
    if ($activeAdminId === false) {
        phase4b1_fail($failures, 'No active admin account found');
    } else {
        phase4b1_pass('At least one active admin exists');
    }

    $functions = [
        'current_admin',
        'require_admin_login',
        'admin_dashboard_data',
        'admin_plans_all',
        'admin_plan_validate',
        'admin_customers_list',
        'admin_customer_by_id',
        'admin_orders_list',
        'admin_order_by_id',
        'admin_pilot_requests_list',
        'admin_pilot_request_by_id',
        'admin_messages_list',
        'admin_message_by_id',
        'admin_audit_logs_list',
        'admin_audit_log_by_id',
    ];

    foreach ($functions as $function) {
        if (!function_exists($function)) {
            phase4b1_fail($failures, 'Missing function: ' . $function);
        } else {
            phase4b1_pass('Loaded function: ' . $function);
        }
    }

    if ($activeAdminId !== false) {
        try {
            $pdo->beginTransaction();

            $code = 'phase4b1_smoke_' . bin2hex(random_bytes(4));
            $data = [
                'code' => $code,
                'name' => 'Phase 4B-1 Smoke Plan',
                'description' => 'Rollback-only validation plan.',
                'price_min_usd' => 1.00,
                'price_max_usd' => 2.00,
                'billing_type' => 'manual',
                'target_limit' => 1,
                'device_limit' => 1,
                'is_active' => 1,
                'sort_order' => 999,
            ];

            $planId = admin_create_plan($data, (int)$activeAdminId);
            $data['name'] = 'Phase 4B-1 Smoke Plan Updated';
            admin_update_plan($planId, $data, (int)$activeAdminId);
            admin_set_plan_active($planId, 0, (int)$activeAdminId);
            $checkedPlan = admin_plan_by_id($planId);

            if ($checkedPlan === null || (string)$checkedPlan['name'] !== $data['name'] || (int)$checkedPlan['is_active'] !== 0) {
                phase4b1_fail($failures, 'Rollback plan CRUD check did not return expected values');
            } else {
                phase4b1_pass('Rollback plan create/update/status check passed');
            }

            $pdo->rollBack();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            phase4b1_fail($failures, 'Rollback plan CRUD check failed: ' . $exception->getMessage());
        }
    }
} catch (Throwable $exception) {
    phase4b1_fail($failures, 'Smoke test exception: ' . $exception->getMessage());
}

if ($failures !== []) {
    echo PHP_EOL . 'Phase 4B-1 smoke test failed.' . PHP_EOL;
    exit(1);
}

echo PHP_EOL . 'Phase 4B-1 smoke test passed.' . PHP_EOL;
