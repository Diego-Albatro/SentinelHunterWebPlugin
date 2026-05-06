<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script must be run from the CLI.\n";
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/site_editor.php';
require_once __DIR__ . '/../app/site_builder.php';
require_once __DIR__ . '/../app/theme_builder.php';
require_once __DIR__ . '/../app/site_revisions.php';

$failures = [];

function cms5_check(bool $condition, string $message, array &$failures): void
{
    if ($condition) {
        echo "PASS {$message}\n";
        return;
    }

    echo "FAIL {$message}\n";
    $failures[] = $message;
}

try {
    cms5_check(cms_revisions_available(), 'site_revisions table is available', $failures);
    cms5_check(function_exists('cms_create_revision'), 'revision helper functions load', $failures);
    cms5_check(function_exists('cms_restore_revision'), 'revision restore helper loads', $failures);

    $page = site_editor_admin_page_by_slug('home');
    cms5_check(is_array($page), 'home page record exists', $failures);
    $section = cms_get_section('home', 'hero');
    cms5_check(is_array($section), 'home hero section exists', $failures);

    $redacted = cms_safe_json_snapshot(['password' => 'secret', 'title' => 'Safe']);
    cms5_check(str_contains($redacted, '[redacted]') && !str_contains($redacted, 'secret'), 'sensitive-looking keys are redacted in snapshots', $failures);

    if (is_array($page) && is_array($section)) {
        db()->beginTransaction();
        try {
            $sectionRevisionId = cms_revision_snapshot_section((int)$section['id'], 'cms5_section_restore_test', 'CMS-5 section restore test');
            cms5_check(is_int($sectionRevisionId) && $sectionRevisionId > 0, 'section revision can be created in rollback transaction', $failures);
            db()->prepare('UPDATE site_sections SET title = :title WHERE id = :id')->execute([':title' => 'CMS5 temporary section title', ':id' => (int)$section['id']]);
            $restoreErrors = cms_restore_revision((int)$sectionRevisionId);
            $restoredSection = site_editor_admin_section_by_id((int)$section['id']);
            cms5_check($restoreErrors === [] && is_array($restoredSection) && (string)$restoredSection['title'] === (string)$section['title'], 'section revision restores in rollback transaction', $failures);

            $pageRevisionId = cms_revision_snapshot_page((int)$page['id'], 'cms5_page_restore_test', 'CMS-5 page restore test');
            cms5_check(is_int($pageRevisionId) && $pageRevisionId > 0, 'page revision can be created in rollback transaction', $failures);
            db()->prepare('UPDATE site_pages SET title = :title WHERE id = :id')->execute([':title' => 'CMS5 temporary page title', ':id' => (int)$page['id']]);
            $pageRestoreErrors = cms_restore_revision((int)$pageRevisionId);
            $restoredPage = site_editor_admin_page_by_slug('home');
            cms5_check($pageRestoreErrors === [] && is_array($restoredPage) && (string)$restoredPage['title'] === (string)$page['title'], 'page revision restores in rollback transaction', $failures);

            $brandSettings = cms_revision_theme_settings_for_group('brand');
            $themeRevisionId = cms_revision_snapshot_theme_group('brand', $brandSettings, 'cms5_theme_restore_test', 'CMS-5 theme restore test');
            cms5_check(is_int($themeRevisionId) && $themeRevisionId > 0, 'theme group revision can be created in rollback transaction', $failures);
            db()->prepare(
                'INSERT INTO site_theme_settings (setting_key, setting_value, created_at, updated_at)
                 VALUES (:setting_key, :setting_value, UTC_TIMESTAMP(), UTC_TIMESTAMP())
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = UTC_TIMESTAMP()'
            )->execute([':setting_key' => 'site_name', ':setting_value' => 'CMS5 Temp']);
            $themeRestoreErrors = cms_restore_revision((int)$themeRevisionId);
            cms5_check($themeRestoreErrors === [], 'theme group revision restores in rollback transaction', $failures);

            $revisions = cms_get_revisions(['entity_type' => 'section']);
            cms5_check($revisions !== [], 'revision list can filter by entity type', $failures);

            db()->rollBack();
            cms5_check(!db()->inTransaction(), 'revision smoke rollback completed', $failures);
        } catch (Throwable $exception) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            throw $exception;
        }
    }

    cms5_check(is_file(__DIR__ . '/../public/admin/site-revisions.php'), 'revision list admin page exists', $failures);
    cms5_check(is_file(__DIR__ . '/../public/admin/site-revision-view.php'), 'revision detail admin page exists', $failures);
    cms5_check(is_file(__DIR__ . '/../docs/revision_history.md'), 'revision history docs exist', $failures);
} catch (Throwable $exception) {
    echo 'FAIL CMS-5 smoke test exception: ' . $exception->getMessage() . "\n";
    $failures[] = 'exception';
}

if ($failures !== []) {
    fwrite(STDERR, 'CMS-5 smoke test failed with ' . count($failures) . " issue(s).\n");
    exit(1);
}

echo "PASS CMS-5 smoke test completed.\n";
exit(0);
