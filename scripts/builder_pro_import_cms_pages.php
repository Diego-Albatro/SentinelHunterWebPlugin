<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro_import_cms_pages.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_cms_importer.php';

$update = in_array('--update', $argv, true);
$dryRun = in_array('--dry-run', $argv, true);
$slug = null;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--slug=')) {
        $slug = builder_pro_normalize_slug(substr($arg, 7));
    }
}

if (!builder_pro_table_available() && !$dryRun) {
    echo "FAIL builder_pages table is not installed. Import database/phase_builder_pro1_schema.sql first.\n";
    exit(1);
}

$slugs = $slug !== null && $slug !== '' ? [$slug] : builder_pro_cms_import_supported_slugs();
$report = builder_pro_import_known_cms_pages([
    'update' => $update,
    'dry_run' => $dryRun,
    'slugs' => $slugs,
]);

foreach ($report['pages'] as $pageSlug => $result) {
    $action = (string)($result['action'] ?? 'skipped');
    $ok = (bool)($result['ok'] ?? false);
    echo ($ok ? 'PASS ' : 'FAIL ') . $action . ': ' . $pageSlug . "\n";
    foreach (($result['warnings'] ?? []) as $warning) {
        echo "PASS warning {$pageSlug}: " . substr((string)$warning, 0, 220) . "\n";
    }
}

echo 'PASS dry-run mode: ' . ($dryRun ? 'yes' : 'no') . "\n";
echo 'PASS update mode: ' . ($update ? 'yes' : 'no') . "\n";
echo 'PASS pages imported: ' . (int)$report['imported'] . "\n";
echo 'PASS pages preserved: ' . (int)$report['preserved'] . "\n";
echo 'PASS pages skipped: ' . (int)$report['skipped'] . "\n";
echo 'PASS warnings: ' . count((array)$report['warnings']) . "\n";

if (!($report['ok'] ?? false)) {
    echo "FAIL Builder Pro CMS import completed with failures.\n";
    exit(1);
}

echo "PASS Builder Pro CMS import completed.\n";
