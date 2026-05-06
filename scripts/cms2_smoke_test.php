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
require_once __DIR__ . '/../app/media_library.php';

$failures = [];

function cms2_check(bool $condition, string $message, array &$failures): void
{
    if ($condition) {
        echo "PASS {$message}\n";
        return;
    }

    echo "FAIL {$message}\n";
    $failures[] = $message;
}

try {
    cms2_check(cms_tables_available(), 'CMS tables are available', $failures);
    cms2_check(count(site_builder_templates()) >= 13, 'section templates are registered', $failures);
    cms2_check(function_exists('site_builder_add_section'), 'builder helper functions load', $failures);
    cms2_check(function_exists('media_assets_all'), 'media helper functions still load', $failures);

    $page = site_editor_admin_page_by_slug('home');
    cms2_check(is_array($page), 'home page record exists', $failures);

    if (is_array($page)) {
        db()->beginTransaction();
        try {
            $before = site_editor_admin_sections_for_page((int)$page['id']);
            $newId = site_builder_add_section((int)$page['id'], 'feature_grid', 0);
            cms2_check($newId > 0, 'builder can add a section in rollback transaction', $failures);

            $newSection = site_editor_admin_section_by_id($newId);
            cms2_check(is_array($newSection) && (string)$newSection['section_type'] === 'feature_grid', 'added section has expected template type', $failures);

            $duplicateId = site_builder_duplicate_section($newId, 0);
            cms2_check($duplicateId > 0, 'builder can duplicate a section in rollback transaction', $failures);

            site_builder_toggle_section($duplicateId, false, 0);
            $disabled = site_editor_admin_section_by_id($duplicateId);
            cms2_check(is_array($disabled) && (int)$disabled['is_enabled'] === 0, 'builder soft-disables section', $failures);

            $after = site_editor_admin_sections_for_page((int)$page['id']);
            $ids = array_map(static fn (array $section): int => (int)$section['id'], $after);
            $errors = site_builder_reorder_sections((int)$page['id'], array_reverse($ids), 0);
            cms2_check($errors === [], 'builder reorder validation succeeds', $failures);

            [$jsonErrors, $json] = site_builder_content_json_for_section(
                ['section_type' => 'feature_grid'],
                ['cards' => [['icon' => '+', 'title' => 'Test', 'body' => 'Body', 'link_text' => 'Docs', 'link_url' => '/docs.php']]]
            );
            cms2_check($jsonErrors === [] && is_string($json) && str_contains($json, 'Test'), 'structured feature card JSON encodes safely', $failures);

            [$invalidJsonErrors] = site_editor_validate_section_input(['content_json' => '{bad json', 'sort_order' => '0']);
            cms2_check($invalidJsonErrors !== [], 'invalid advanced JSON is rejected', $failures);
            cms2_check(is_array(media_assets_all()), 'media picker source can list assets', $failures);

            db()->rollBack();
            cms2_check(count($before) === count(site_editor_admin_sections_for_page((int)$page['id'])), 'rollback left section count unchanged', $failures);
        } catch (Throwable $exception) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            throw $exception;
        }
    }

    cms2_check(is_file(__DIR__ . '/../public/admin/site-builder.php'), 'admin builder page exists', $failures);
    cms2_check(is_file(__DIR__ . '/../docs/site_builder.md'), 'site builder docs exist', $failures);
} catch (Throwable $exception) {
    echo 'FAIL CMS-2 smoke test exception: ' . $exception->getMessage() . "\n";
    $failures[] = 'exception';
}

if ($failures !== []) {
    fwrite(STDERR, 'CMS-2 smoke test failed with ' . count($failures) . " issue(s).\n");
    exit(1);
}

echo "PASS CMS-2 smoke test completed.\n";
exit(0);
