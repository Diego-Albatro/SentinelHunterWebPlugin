<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script must be run from the command line.\n";
    exit(1);
}

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/app/config.php';
require_once BASE_PATH . '/app/helpers.php';
require_once BASE_PATH . '/app/db.php';

$requiredTables = [
    'users',
    'plans',
    'orders',
    'pilot_review_requests',
];

try {
    $pdo = db();
    $failures = [];

    foreach ($requiredTables as $table) {
        if (!phase3_table_exists($pdo, $table)) {
            $failures[] = 'Missing table: ' . $table;
        }
    }

    if (!phase3_pilot_plan_exists($pdo)) {
        $failures[] = 'Missing active pilot_review plan.';
    }

    if ($failures !== []) {
        foreach ($failures as $failure) {
            echo 'FAIL: ' . $failure . "\n";
        }
        exit(1);
    }

    echo "PASS: Phase 3 required tables exist.\n";
    echo "PASS: Active pilot_review plan exists.\n";
    exit(0);
} catch (Throwable $exception) {
    echo "FAIL: Phase 3 smoke test could not connect or query the database.\n";
    exit(1);
}

function phase3_table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS table_count
         FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = :table_name'
    );
    $stmt->execute([':table_name' => $table]);

    return (int)($stmt->fetch()['table_count'] ?? 0) === 1;
}

function phase3_pilot_plan_exists(PDO $pdo): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS plan_count
         FROM plans
         WHERE code = :code AND is_active = 1'
    );
    $stmt->execute([':code' => 'pilot_review']);

    return (int)($stmt->fetch()['plan_count'] ?? 0) >= 1;
}
