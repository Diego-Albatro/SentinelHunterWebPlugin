<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro3p2_smoke_test.php is CLI-only.\n");
    exit(1);
}

$basePath = dirname(__DIR__);
$failures = 0;

function bp3p2_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp3p2_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp3p2_check(bool $condition, string $message): void
{
    $condition ? bp3p2_pass($message) : bp3p2_fail($message);
}

$builderPage = $basePath . '/public/admin/builder-pro.php';
$apiPage = $basePath . '/public/admin/builder-pro-api.php';
$previewPage = $basePath . '/public/admin/builder-pro-preview.php';
$cssFile = $basePath . '/public/assets/css/builder-pro.css';
$jsFile = $basePath . '/public/assets/js/builder-pro.js';
$docFile = $basePath . '/docs/builder_pro_ui_assets.md';

bp3p2_check(is_file($cssFile), 'public/assets/css/builder-pro.css exists');
bp3p2_check(is_file($jsFile), 'public/assets/js/builder-pro.js exists');
bp3p2_check(is_file($docFile), 'Builder Pro UI asset docs exist');

$source = file_get_contents($builderPage) ?: '';
$apiSource = file_get_contents($apiPage) ?: '';
$previewSource = file_get_contents($previewPage) ?: '';
$css = file_get_contents($cssFile) ?: '';
$js = file_get_contents($jsFile) ?: '';

bp3p2_check(str_contains($source, '/assets/css/builder-pro.css'), 'builder-pro.php references /assets/css/builder-pro.css');
bp3p2_check(str_contains($source, '/assets/js/builder-pro.js'), 'builder-pro.php references /assets/js/builder-pro.js');
foreach (['sbp-admin-shell', 'sbp-workspace', 'sbp-sidebar', 'sbp-canvas', 'sbp-preview-frame'] as $hook) {
    bp3p2_check(str_contains($source, $hook), "builder-pro.php contains .{$hook}");
}
bp3p2_check(!preg_match('/<style\b/i', $source), 'builder-pro.php does not contain inline style block');
bp3p2_check(!preg_match('/<script\b(?![^>]*\bsrc=)/i', $source), 'builder-pro.php does not contain inline script block');

$requiredSelectors = [
    '.sbp-admin-shell',
    '.sbp-topbar',
    '.sbp-brand',
    '.sbp-toolbar-actions',
    '.sbp-status-badge',
    '.sbp-workspace',
    '.sbp-sidebar',
    '.sbp-sidebar-tabs',
    '.sbp-tab-button',
    '.sbp-tab-panel',
    '.sbp-tree',
    '.sbp-tree-node',
    '.sbp-inspector',
    '.sbp-field',
    '.sbp-input',
    '.sbp-select',
    '.sbp-textarea',
    '.sbp-button',
    '.sbp-button-primary',
    '.sbp-canvas',
    '.sbp-device-frame',
    '.sbp-preview-frame',
    '.sbp-json-editor',
    '.sbp-message',
];
foreach ($requiredSelectors as $selector) {
    bp3p2_check(str_contains($css, $selector), "CSS contains {$selector}");
}
bp3p2_check(str_contains($css, 'height: 100vh'), 'CSS contains full-screen shell rules');
bp3p2_check(str_contains($css, 'grid-template-columns: var(--sbp-sidebar-width) minmax(0, 1fr)'), 'CSS contains sidebar layout rules');
bp3p2_check(str_contains($css, 'min-height: 680px'), 'CSS contains large preview frame rules');

bp3p2_check(str_contains($js, 'function showTab'), 'JS contains tab switching logic');
bp3p2_check(str_contains($js, 'data-bp-device'), 'JS contains device mode logic');
bp3p2_check(str_contains($js, 'async function refreshPreview'), 'JS contains refresh preview logic');
bp3p2_check(str_contains($js, 'async function saveJson'), 'JS contains save JSON logic');
bp3p2_check(str_contains($js, 'preview_url'), 'JS loads CSP-safe preview URLs');

bp3p2_check(str_contains($apiSource, 'is_post_request()'), 'API remains POST-only');
bp3p2_check(str_contains($apiSource, 'csrf_token_is_valid'), 'API remains CSRF-protected');
bp3p2_check(str_contains($apiSource, 'builder_pro_api_preview_url'), 'API returns preview URL for refreshed renders');
bp3p2_check(str_contains($previewSource, 'require_admin_login()'), 'preview route still requires admin login');
bp3p2_check(str_contains($previewSource, "frame-ancestors 'self'"), 'preview route is frameable by same-origin builder shell');
bp3p2_check(str_contains($previewSource, "asset=css"), 'preview route supports external generated CSS');

bp3p2_check(is_file($basePath . '/app/license_api.php'), 'license API file remains present');
bp3p2_check(!is_file($basePath . '/public/admin/visual-builder.php'), 'old CMS-9 visual builder file is not restored');

if ($failures > 0) {
    echo "FAIL Builder-Pro-3P2 smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-3P2 smoke test completed.\n";
