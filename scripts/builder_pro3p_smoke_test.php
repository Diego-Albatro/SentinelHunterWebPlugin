<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro3p_smoke_test.php is CLI-only.\n");
    exit(1);
}

$basePath = dirname(__DIR__);
$failures = 0;

function bp3p_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp3p_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp3p_check(bool $condition, string $message): void
{
    $condition ? bp3p_pass($message) : bp3p_fail($message);
}

$builderPage = $basePath . '/public/admin/builder-pro.php';
$apiPage = $basePath . '/public/admin/builder-pro-api.php';
$previewPage = $basePath . '/public/admin/builder-pro-preview.php';
$docPage = $basePath . '/docs/builder_pro_admin_ui.md';

bp3p_check(is_file($builderPage), 'builder-pro admin page exists');
bp3p_check(is_file($apiPage), 'builder-pro API page exists');
bp3p_check(is_file($previewPage), 'builder-pro preview page exists');
bp3p_check(is_file($docPage), 'Builder-Pro-3P UI docs exist');

$source = file_get_contents($builderPage) ?: '';
$apiSource = file_get_contents($apiPage) ?: '';
$previewSource = file_get_contents($previewPage) ?: '';

bp3p_check(str_contains($source, 'class="sbp-admin-shell"'), 'builder-pro admin page contains full-screen shell hook');
bp3p_check(str_contains($source, 'data-sbp-topbar'), 'contains top toolbar hook');
bp3p_check(str_contains($source, 'data-sbp-sidebar'), 'contains sidebar hook');
bp3p_check(str_contains($source, 'data-sbp-preview-canvas'), 'contains preview canvas hook');
bp3p_check(str_contains($source, 'data-bp-tab="structure"'), 'contains Structure tab hook');
bp3p_check(str_contains($source, 'data-bp-tab="content"'), 'contains Content tab hook');
bp3p_check(str_contains($source, 'data-bp-tab="style"'), 'contains Style tab hook');
bp3p_check(str_contains($source, 'data-bp-tab="advanced"'), 'contains Advanced tab hook');
bp3p_check(str_contains($source, 'data-bp-tab="json"'), 'contains JSON tab hook');
bp3p_check(str_contains($source, 'data-bp-status'), 'contains status badge hook');
bp3p_check(str_contains($source, 'data-bp-device="desktop"') && str_contains($source, 'data-bp-device="tablet"') && str_contains($source, 'data-bp-device="mobile"'), 'contains device mode controls');
bp3p_check(str_contains($source, 'data-bp-back-admin'), 'contains Back to Admin control');
bp3p_check(str_contains($source, 'data-bp-save'), 'contains Save JSON control');
bp3p_check(str_contains($source, 'data-bp-refresh'), 'contains Refresh Preview control');
bp3p_check(str_contains($source, 'sbp-preview-frame'), 'contains large preview frame styling');
bp3p_check(!str_contains($source, 'render_admin_header'), 'builder page does not use normal admin layout header');
bp3p_check(!str_contains($source, '/assets/css/style.css'), 'builder UI does not reference public/assets/css/style.css');
bp3p_check(!str_contains($source, '/assets/js/app.js'), 'builder UI does not reference public/assets/js/app.js');

bp3p_check(str_contains($apiSource, 'is_post_request()'), 'API remains POST-only');
bp3p_check(str_contains($apiSource, 'csrf_token_is_valid'), 'API remains CSRF-protected');
bp3p_check(str_contains($previewSource, 'require_admin_login()'), 'preview route still requires admin login');

bp3p_check(is_file($basePath . '/app/license_api.php'), 'license API file remains present');
bp3p_check(!is_file($basePath . '/public/admin/visual-builder.php'), 'old CMS-9 visual builder file is not restored');

if ($failures > 0) {
    echo "FAIL Builder-Pro-3P smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-3P smoke test completed.\n";
