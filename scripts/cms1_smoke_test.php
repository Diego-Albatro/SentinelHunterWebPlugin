<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script must be run from the CLI.\n";
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/site_editor.php';
require_once __DIR__ . '/../app/media_library.php';

$failures = [];

function cms1_check(bool $condition, string $message, array &$failures): void
{
    if ($condition) {
        echo "PASS {$message}\n";
        return;
    }

    echo "FAIL {$message}\n";
    $failures[] = $message;
}

try {
    $requiredTables = ['site_pages', 'site_sections', 'site_theme_settings', 'media_assets'];
    $stmt = db()->query(
        "SELECT table_name
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name IN ('site_pages', 'site_sections', 'site_theme_settings', 'media_assets')"
    );
    $tables = array_map(static fn (array $row): string => (string)$row['table_name'], $stmt->fetchAll());
    foreach ($requiredTables as $table) {
        cms1_check(in_array($table, $tables, true), "table exists: {$table}", $failures);
    }

    $pageStmt = db()->query("SELECT slug FROM site_pages WHERE slug IN ('home','product','pricing','pilot_review','docs','contact','login','register','dashboard')");
    $pageSlugs = array_map(static fn (array $row): string => (string)$row['slug'], $pageStmt->fetchAll());
    foreach (cms_allowed_page_slugs() as $slug) {
        cms1_check(in_array($slug, $pageSlugs, true), "page seeded: {$slug}", $failures);
    }

    cms1_check(function_exists('cms_get_section'), 'CMS helper functions load', $failures);
    cms1_check(function_exists('media_handle_upload'), 'media helper functions load', $failures);
    cms1_check(is_array(require __DIR__ . '/../app/site_content.php'), 'public fallback content loads', $failures);
    cms1_check(is_dir(__DIR__ . '/../public/uploads'), 'public uploads directory exists', $failures);
    cms1_check(is_file(__DIR__ . '/../public/uploads/.htaccess'), 'uploads .htaccess exists', $failures);

    $htaccess = is_file(__DIR__ . '/../public/uploads/.htaccess')
        ? (string)file_get_contents(__DIR__ . '/../public/uploads/.htaccess')
        : '';
    cms1_check(str_contains($htaccess, 'Options -Indexes'), 'uploads directory indexes disabled', $failures);
    cms1_check(str_contains($htaccess, 'FilesMatch') && str_contains($htaccess, 'php'), 'uploads script execution blocked', $failures);

    foreach ([
        '/../app/license_api.php',
        '/../public/api/license/activate.php',
        '/../public/api/license/verify.php',
        '/../public/api/license/deactivate.php',
    ] as $path) {
        cms1_check(is_file(__DIR__ . $path), 'license API file present: ' . basename($path), $failures);
    }
} catch (Throwable $exception) {
    echo 'FAIL CMS-1 smoke test exception: ' . $exception->getMessage() . "\n";
    $failures[] = 'exception';
}

if ($failures !== []) {
    fwrite(STDERR, 'CMS-1 smoke test failed with ' . count($failures) . " issue(s).\n");
    exit(1);
}

echo "PASS CMS-1 smoke test completed.\n";
exit(0);
