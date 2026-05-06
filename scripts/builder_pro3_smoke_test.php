<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro3_smoke_test.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_admin.php';

$basePath = dirname(__DIR__);
$failures = 0;

function bp3_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp3_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp3_check(bool $condition, string $message): void
{
    $condition ? bp3_pass($message) : bp3_fail($message);
}

bp3_check(function_exists('builder_pro_table_available'), 'builder_pro_storage loads');
bp3_check(function_exists('builder_pro_admin_render_preview'), 'builder_pro_admin loads');

$requiredFiles = [
    'public/admin/builder-pro.php',
    'public/admin/builder-pro-api.php',
    'public/admin/builder-pro-preview.php',
    'docs/builder_pro_admin_shell.md',
    'app/license_api.php',
    'public/api/license/activate.php',
    'public/api/license/verify.php',
    'public/api/license/deactivate.php',
];

foreach ($requiredFiles as $file) {
    bp3_check(is_file($basePath . '/' . $file), "{$file} exists");
}

$sample = builder_pro_load_sample_page();
bp3_check(builder_pro_validate_page_json($sample) === [], 'sample JSON validates');

$load = builder_pro_load_page('home');
bp3_check((bool)($load['ok'] ?? false), 'load_page helper works');
bp3_check(is_array($load['page'] ?? null), 'load_page returns page data or sample data');

$render = builder_pro_admin_render_preview($sample);
bp3_check((bool)($render['ok'] ?? false), 'sample JSON renders through preview flow');
bp3_check(str_contains((string)($render['html'] ?? ''), 'Secure. Detect. Respond'), 'rendered preview includes expected content');

$invalid = builder_pro_admin_validate_json('{bad json');
bp3_check($invalid['ok'] === false, 'invalid JSON is rejected');

$unsafeScript = $sample;
$unsafeScript['tree']['children'][0]['children'][0]['children'][0]['settings']['content']['text'] = '<script>alert(1)</script>';
bp3_check(builder_pro_admin_validate_json($unsafeScript)['ok'] === false, 'script tags are rejected');

$unsafeUrl = $sample;
$unsafeUrl['tree']['children'][0]['children'][0]['children'][0]['children'][2]['settings']['content']['button_url'] = 'javascript:alert(1)';
bp3_check(builder_pro_admin_validate_json($unsafeUrl)['ok'] === false, 'javascript URLs are rejected');
bp3_check(builder_pro_admin_save_page('home', $unsafeUrl)['ok'] === false, 'save_page validates JSON before storage');

if (!builder_pro_table_available()) {
    $save = builder_pro_admin_save_page('home', $sample);
    bp3_check((bool)($save['ok'] ?? false) && !((bool)($save['saved'] ?? true)), 'sample mode save returns warning without failing');
} else {
    try {
        db()->beginTransaction();
        $save = builder_pro_admin_save_page('builder_pro3_smoke', builder_pro_page_for_slug('builder_pro3_smoke', $sample));
        bp3_check((bool)($save['ok'] ?? false), 'database save works in rollback transaction');
        db()->rollBack();
    } catch (Throwable) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        bp3_fail('database save works in rollback transaction');
    }
}

$shellSource = file_get_contents($basePath . '/public/admin/builder-pro.php') ?: '';
bp3_check(str_contains($shellSource, 'data-bp-topbar'), 'builder shell contains top bar hook');
bp3_check(str_contains($shellSource, 'data-bp-sidebar'), 'builder shell contains sidebar hook');
bp3_check(str_contains($shellSource, 'data-bp-preview-pane'), 'builder shell contains preview pane hook');
bp3_check(str_contains($shellSource, 'data-bp-tab="structure"'), 'builder shell contains tree tab hook');
bp3_check(str_contains($shellSource, 'data-bp-tab="json"'), 'builder shell contains JSON tab hook');

$apiSource = file_get_contents($basePath . '/public/admin/builder-pro-api.php') ?: '';
bp3_check(str_contains($apiSource, 'is_post_request()'), 'API route contains POST-only guard');
bp3_check(str_contains($apiSource, 'csrf_token_is_valid'), 'API route contains CSRF guard');
foreach (['load_page', 'save_page', 'validate_json', 'render_preview', 'reset_sample'] as $action) {
    bp3_check(str_contains($apiSource, "'{$action}'"), "API supports {$action}");
}

bp3_check(!is_file($basePath . '/public/admin/visual-builder.php'), 'old CMS-9 visual builder file is not restored');

if ($failures > 0) {
    echo "FAIL Builder-Pro-3 smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-3 smoke test completed.\n";
