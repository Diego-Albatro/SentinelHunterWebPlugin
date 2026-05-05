<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script must be run from the CLI.\n";
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/site_editor.php';

$updateExisting = in_array('--update', $argv ?? [], true);

try {
    $result = site_editor_seed_content($updateExisting);
    echo "PASS CMS-1 seed completed.\n";
    echo 'Pages changed: ' . $result['pages'] . "\n";
    echo 'Sections changed: ' . $result['sections'] . "\n";
    echo 'Theme settings changed: ' . $result['theme_settings'] . "\n";
    if (!$updateExisting) {
        echo "Existing rows were preserved. Use --update to refresh seed-owned defaults.\n";
    }
    exit(0);
} catch (Throwable $exception) {
    fwrite(STDERR, 'FAIL CMS-1 seed failed: ' . $exception->getMessage() . "\n");
    exit(1);
}
