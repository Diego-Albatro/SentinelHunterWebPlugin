<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro_seed_pages.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_storage.php';

$forceFrame = in_array('--force-frame', $argv, true);
$update = in_array('--update', $argv, true) || $forceFrame;

if (!builder_pro_table_available()) {
    echo "FAIL builder_pages table is not installed. Import database/phase_builder_pro1_schema.sql first.\n";
    exit(1);
}

$inserted = 0;
$updated = 0;
$preserved = 0;
$failed = 0;

foreach (builder_pro_known_page_slugs() as $slug) {
    $exists = builder_pro_page_exists($slug);
    if ($exists && !$update) {
        $preserved++;
        echo "PASS preserved existing page: {$slug}\n";
        continue;
    }

    $pageJson = builder_pro_seed_page_json($slug);
    $errors = builder_pro_validate_page_json($pageJson);
    if ($errors !== []) {
        $failed++;
        echo "FAIL seed JSON did not validate for {$slug}\n";
        continue;
    }

    $result = builder_pro_save_page($slug, $pageJson, 'draft');
    if (!($result['ok'] ?? false) || !($result['saved'] ?? false)) {
        $failed++;
        echo "FAIL could not seed page: {$slug}\n";
        continue;
    }

    if ($exists) {
        $updated++;
        echo "PASS updated page: {$slug}\n";
    } else {
        $inserted++;
        echo "PASS inserted page: {$slug}\n";
    }
}

echo "PASS update mode: " . ($update ? 'yes' : 'no') . "\n";
echo "PASS force frame mode: " . ($forceFrame ? 'yes' : 'no') . "\n";
echo "PASS pages inserted: {$inserted}\n";
echo "PASS pages updated: {$updated}\n";
echo "PASS pages preserved: {$preserved}\n";

if ($failed > 0) {
    echo "FAIL Builder Pro page seed completed with {$failed} failure(s).\n";
    exit(1);
}

echo "PASS Builder Pro page seed completed.\n";
