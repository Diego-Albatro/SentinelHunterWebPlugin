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
require_once __DIR__ . '/../app/media_manager.php';

$failures = [];

function cms7_apply_schema_migration(): void
{
    $path = __DIR__ . '/../database/phase_cms7_schema.sql';
    $sql = is_file($path) ? (string)file_get_contents($path) : '';
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        $result = db()->query($statement);
        if ($result !== false) {
            $result->fetchAll();
            $result->closeCursor();
        }
    }
}

function cms7_check(bool $condition, string $message, array &$failures): void
{
    if ($condition) {
        echo "PASS {$message}\n";
        return;
    }

    echo "FAIL {$message}\n";
    $failures[] = $message;
}

try {
    if (in_array('--migrate', $argv ?? [], true)) {
        cms7_apply_schema_migration();
        echo "PASS CMS-7 migration applied.\n";
    }

    cms7_check(cms_tables_available(), 'CMS tables are available', $failures);
    cms7_check(media_manager_columns_available(), 'CMS-7 media columns are available', $failures);
    cms7_check(function_exists('media_manager_find_usage'), 'media manager usage helper loads', $failures);
    cms7_check(function_exists('media_manager_archive_asset'), 'media manager archive helper loads', $failures);
    cms7_check(function_exists('media_manager_replace_asset'), 'media manager replace helper loads', $failures);
    cms7_check(media_manager_validate_category('icons') === 'icons', 'allowed media category validates', $failures);
    cms7_check(media_manager_validate_category('unsafe') === 'misc', 'unsafe media category normalizes to misc', $failures);
    cms7_check(isset(media_allowed_mime_types()['webp']) && !isset(media_allowed_mime_types()['svg']), 'upload MIME allowlist excludes SVG', $failures);

    $page = site_editor_admin_page_by_slug('home');
    cms7_check(is_array($page), 'home page exists for rollback media test', $failures);

    if (is_array($page) && media_manager_columns_available()) {
        db()->beginTransaction();
        try {
            $path = '/uploads/pages/cms7-smoke-test.webp';
            $stmt = db()->prepare(
                'INSERT INTO media_assets
                 (original_name, title, stored_name, file_path, mime_type, file_size, category, alt_text, uploaded_by_admin_id, is_archived, created_at, updated_at)
                 VALUES
                 (:original_name, :title, :stored_name, :file_path, :mime_type, :file_size, :category, :alt_text, NULL, 0, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
            );
            $stmt->execute([
                ':original_name' => 'cms7-smoke-test.webp',
                ':title' => 'CMS7 Smoke Test',
                ':stored_name' => 'cms7-smoke-test.webp',
                ':file_path' => $path,
                ':mime_type' => 'image/webp',
                ':file_size' => 1024,
                ':category' => 'pages',
                ':alt_text' => 'CMS7 smoke test image',
            ]);
            $assetId = (int)db()->lastInsertId();
            cms7_check($assetId > 0, 'test media asset inserted in rollback transaction', $failures);

            $sectionStmt = db()->prepare(
                'INSERT INTO site_sections
                 (page_id, section_key, section_type, title, image_path, content_json, is_enabled, sort_order, created_at, updated_at)
                 VALUES
                 (:page_id, :section_key, :section_type, :title, :image_path, :content_json, 1, 9999, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
            );
            $sectionStmt->execute([
                ':page_id' => (int)$page['id'],
                ':section_key' => 'cms7_smoke_media',
                ':section_type' => 'media_panel',
                ':title' => 'CMS7 media usage',
                ':image_path' => $path,
                ':content_json' => json_encode(['image' => $path], JSON_THROW_ON_ERROR),
            ]);

            db()->prepare(
                'INSERT INTO site_theme_settings (setting_key, setting_value, created_at, updated_at)
                 VALUES (:setting_key, :setting_value, UTC_TIMESTAMP(), UTC_TIMESTAMP())
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = UTC_TIMESTAMP()'
            )->execute([':setting_key' => 'cms7_smoke_media_path', ':setting_value' => $path]);

            $usage = media_manager_asset_usage($assetId);
            cms7_check(count($usage) >= 2, 'usage detection finds section and theme references', $failures);

            $metadataErrors = media_manager_update_metadata($assetId, ['title' => 'Updated CMS7 Asset', 'alt_text' => 'Updated alt', 'category' => 'icons'], 0);
            $updatedAsset = media_manager_asset($assetId);
            cms7_check($metadataErrors === [] && is_array($updatedAsset) && (string)$updatedAsset['category'] === 'icons' && (string)$updatedAsset['title'] === 'Updated CMS7 Asset', 'metadata update works in rollback transaction', $failures);

            $archiveErrors = media_manager_archive_asset($assetId, 0);
            $archivedAsset = media_manager_asset($assetId);
            cms7_check($archiveErrors === [] && is_array($archivedAsset) && (int)$archivedAsset['is_archived'] === 1, 'archive sets soft-delete flag', $failures);

            $unarchiveErrors = media_manager_unarchive_asset($assetId, 0);
            $activeAsset = media_manager_asset($assetId);
            cms7_check($unarchiveErrors === [] && is_array($activeAsset) && (int)$activeAsset['is_archived'] === 0, 'unarchive clears soft-delete flag', $failures);

            $activeAssets = media_manager_assets(['archive' => 'active', 'q' => 'Updated CMS7 Asset']);
            cms7_check($activeAssets !== [], 'media manager search finds updated metadata', $failures);

            [$replaceErrors, $replacement] = media_manager_replace_asset($assetId, [], 'pages', 'Replacement alt', 0);
            cms7_check($replaceErrors !== [] && $replacement === null, 'replacement rejects missing upload safely', $failures);

            db()->rollBack();
            cms7_check(!db()->inTransaction(), 'media manager rollback completed', $failures);
        } catch (Throwable $exception) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            throw $exception;
        }
    }

    cms7_check(is_file(__DIR__ . '/../public/admin/media-edit.php'), 'media edit admin page exists', $failures);
    cms7_check(is_file(__DIR__ . '/../public/admin/media-usage.php'), 'media usage admin page exists', $failures);
    cms7_check(is_file(__DIR__ . '/../public/admin/media-replace.php'), 'media replace admin page exists', $failures);
    cms7_check(is_file(__DIR__ . '/../docs/media_manager.md'), 'media manager docs exist', $failures);
    cms7_check(is_file(__DIR__ . '/../public/api/license/activate.php'), 'license API file still present', $failures);
} catch (Throwable $exception) {
    echo 'FAIL CMS-7 smoke test exception: ' . $exception->getMessage() . "\n";
    $failures[] = 'exception';
}

if ($failures !== []) {
    fwrite(STDERR, 'CMS-7 smoke test failed with ' . count($failures) . " issue(s).\n");
    exit(1);
}

echo "PASS CMS-7 smoke test completed.\n";
exit(0);
