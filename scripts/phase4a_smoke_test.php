<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script must be run from the command line.\n";
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';

$requiredTables = [
    'admins',
    'users',
    'orders',
    'licenses',
    'pilot_review_requests',
    'contact_messages',
    'audit_logs',
];

$requiredFunctions = [
    'current_admin',
    'admin_is_logged_in',
    'require_admin_login',
    'login_admin',
    'logout_admin',
    'find_admin_by_email',
    'verify_admin_login',
    'admin_session_regenerate',
    'admin_dashboard_data',
];

try {
    $pdo = db();
    $failures = [];

    foreach ($requiredTables as $table) {
        if (!phase4a_table_exists($pdo, $table)) {
            $failures[] = 'Missing table: ' . $table;
        }
    }

    foreach ($requiredFunctions as $function) {
        if (!function_exists($function)) {
            $failures[] = 'Missing function: ' . $function;
        }
    }

    if (!phase4a_active_admin_exists($pdo)) {
        $failures[] = 'No active admin exists.';
    }

    if ($failures !== []) {
        foreach ($failures as $failure) {
            echo 'FAIL: ' . $failure . "\n";
        }
        exit(1);
    }

    echo "PASS: Phase 4A required tables exist.\n";
    echo "PASS: Admin auth helpers are loaded.\n";
    echo "PASS: At least one active admin exists.\n";
    exit(0);
} catch (Throwable $exception) {
    echo "FAIL: Phase 4A smoke test could not connect or query the database.\n";
    exit(1);
}

function phase4a_table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS table_count
         FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = :table_name'
    );
    $stmt->execute([':table_name' => $table]);

    return (int)($stmt->fetch()['table_count'] ?? 0) === 1;
}

function phase4a_active_admin_exists(PDO $pdo): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) AS admin_count FROM admins WHERE status = :status');
    $stmt->execute([':status' => 'active']);

    return (int)($stmt->fetch()['admin_count'] ?? 0) >= 1;
}
