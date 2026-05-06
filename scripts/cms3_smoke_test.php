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

$failures = [];

function cms3_check(bool $condition, string $message, array &$failures): void
{
    if ($condition) {
        echo "PASS {$message}\n";
        return;
    }

    echo "FAIL {$message}\n";
    $failures[] = $message;
}

try {
    cms3_check(cms_tables_available(), 'CMS tables are available', $failures);
    cms3_check(function_exists('cms_preview_enabled'), 'preview helper functions load', $failures);
    cms3_check(function_exists('cms_builder_preview_url'), 'builder preview URL helper loads', $failures);
    cms3_check(function_exists('cms_public_page_path_for_slug'), 'public page path helper loads', $failures);

    cms3_check(cms_public_page_path_for_slug('pilot_review') === '/pilot-review.php', 'pilot review public path maps safely', $failures);

    $previewUrl = cms_builder_preview_url('home', 'hero');
    cms3_check(str_contains($previewUrl, '/admin/site-preview.php'), 'builder preview uses admin preview route', $failures);
    cms3_check(str_contains($previewUrl, 'cms_preview=1'), 'builder preview URL includes preview flag', $failures);
    cms3_check(str_contains($previewUrl, 'cms_section=hero'), 'builder preview URL includes section highlight', $failures);

    $publicPreviewUrl = cms_public_preview_url('pricing', 'hero');
    cms3_check(str_contains($publicPreviewUrl, '/pricing.php'), 'public preview URL maps selected page', $failures);
    cms3_check(str_contains($publicPreviewUrl, 'cms_preview=1'), 'public preview URL includes preview flag', $failures);

    $_GET['cms_preview'] = '1';
    $_GET['cms_section'] = 'hero';
    $section = cms_get_section('home', 'hero');
    cms3_check(is_array($section), 'home hero section exists for preview marker test', $failures);
    cms3_check(cms_preview_enabled(), 'preview flag is detected', $failures);
    cms3_check(cms_preview_selected_section() === 'hero', 'selected section key is normalized', $failures);
    cms3_check(str_contains(cms_preview_section_classes($section), 'cms-preview-section'), 'preview section class is generated', $failures);
    cms3_check(str_contains(cms_preview_section_classes($section), 'is-cms-preview-selected'), 'selected preview section class is generated', $failures);
    cms3_check(str_contains(cms_preview_section_attrs($section), 'data-cms-section="hero"'), 'preview data attribute is generated', $failures);
    cms3_check(cms_admin_preview_edit_link($section) === '', 'preview edit link is hidden without admin session', $failures);
    unset($_GET['cms_preview'], $_GET['cms_section']);

    $builderSource = file_get_contents(__DIR__ . '/../public/admin/site-builder.php') ?: '';
    cms3_check(str_contains($builderSource, 'data-builder-preview-frame'), 'builder page contains preview iframe hook', $failures);
    cms3_check(str_contains($builderSource, 'data-builder-preview-url'), 'builder page contains section preview buttons', $failures);
    cms3_check(is_file(__DIR__ . '/../public/admin/site-preview.php'), 'admin preview proxy exists', $failures);
    cms3_check(is_file(__DIR__ . '/../docs/site_preview.md'), 'site preview docs exist', $failures);
} catch (Throwable $exception) {
    echo 'FAIL CMS-3 smoke test exception: ' . $exception->getMessage() . "\n";
    $failures[] = 'exception';
}

if ($failures !== []) {
    fwrite(STDERR, 'CMS-3 smoke test failed with ' . count($failures) . " issue(s).\n");
    exit(1);
}

echo "PASS CMS-3 smoke test completed.\n";
exit(0);
