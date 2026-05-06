<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script must be run from the CLI.\n";
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';

$failures = [];

function cms8_check(bool $condition, string $message, array &$failures): void
{
    if ($condition) {
        echo "PASS {$message}\n";
        return;
    }

    echo "FAIL {$message}\n";
    $failures[] = $message;
}

function cms8_table_exists(string $table): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) AS table_count
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name = :table_name'
    );
    $stmt->execute([':table_name' => $table]);
    $row = $stmt->fetch();

    return (int)($row['table_count'] ?? 0) > 0;
}

function cms8_git_tracked(string $path): bool
{
    $command = 'git ls-files -- ' . escapeshellarg($path);
    $output = [];
    $code = 0;
    @exec($command, $output, $code);

    return $code === 0 && trim(implode('', $output)) !== '';
}

try {
    cms8_check(PHP_VERSION_ID >= 80200, 'PHP CLI version is 8.2 or newer', $failures);

    foreach ([
        'app',
        'database',
        'docs',
        'public',
        'public/admin',
        'public/api/license',
        'public/assets/css',
        'public/assets/js',
        'public/uploads',
        'scripts',
    ] as $dir) {
        cms8_check(is_dir(BASE_PATH . '/' . $dir), 'required directory exists: ' . $dir, $failures);
    }

    foreach ([
        'app/site_editor.php',
        'app/site_builder.php',
        'app/theme_builder.php',
        'app/site_revisions.php',
        'app/block_library.php',
        'app/media_library.php',
        'app/media_manager.php',
        'public/admin/site-editor.php',
        'public/admin/site-builder.php',
        'public/admin/theme-builder.php',
        'public/admin/site-preview.php',
        'public/admin/site-revisions.php',
        'public/admin/media.php',
        'app/license_api.php',
        'public/api/license/activate.php',
        'public/api/license/verify.php',
        'public/api/license/deactivate.php',
        'database/schema.sql',
        'database/phase_cms1_schema.sql',
        'database/phase_cms5_schema.sql',
        'database/phase_cms7_schema.sql',
        '.env.example',
        'public/assets/css/style.css',
        'public/assets/js/app.js',
    ] as $file) {
        cms8_check(is_file(BASE_PATH . '/' . $file), 'required file exists: ' . $file, $failures);
    }

    foreach ([
        'site_pages',
        'site_sections',
        'site_theme_settings',
        'media_assets',
        'site_revisions',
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
        cms8_check(cms8_table_exists($table), 'required table exists: ' . $table, $failures);
    }

    foreach ([
        '.htaccess',
        'public/admin/.htaccess',
        'public/api/.htaccess',
        'public/uploads/.htaccess',
    ] as $file) {
        cms8_check(is_file(BASE_PATH . '/' . $file), 'htaccess protection exists: ' . $file, $failures);
    }

    cms8_check(is_file(BASE_PATH . '/.env'), '.env exists locally for testing', $failures);
    cms8_check(!cms8_git_tracked('.env'), '.env is not tracked by git', $failures);

    foreach (['login_cookies.txt', 'login_page.html', 'login_result.html', 'csrf.txt', 'cd', 'git'] as $junk) {
        cms8_check(!is_file(BASE_PATH . '/' . $junk), 'local junk file absent: ' . $junk, $failures);
    }

    cms8_check(is_file(BASE_PATH . '/docs/final_deployment_runbook.md'), 'final deployment runbook exists', $failures);
    cms8_check(is_file(BASE_PATH . '/docs/cms_release_checklist.md'), 'CMS release checklist exists', $failures);
    cms8_check(is_file(BASE_PATH . '/docs/migration_order.md'), 'migration order doc exists', $failures);
    cms8_check(is_file(BASE_PATH . '/docs/rollback_plan.md'), 'rollback plan exists', $failures);
    cms8_check(is_file(BASE_PATH . '/scripts/build_deploy_package.php'), 'deployment package builder exists', $failures);
    cms8_check(is_file(BASE_PATH . '/scripts/deploy_package_manifest.php'), 'deployment manifest helper exists', $failures);
} catch (Throwable $exception) {
    echo 'FAIL CMS-8 final QA exception: ' . $exception->getMessage() . PHP_EOL;
    $failures[] = 'exception';
}

if ($failures !== []) {
    fwrite(STDERR, 'CMS-8 final QA failed with ' . count($failures) . " issue(s).\n");
    exit(1);
}

echo "PASS CMS-8 final QA completed.\n";
exit(0);
