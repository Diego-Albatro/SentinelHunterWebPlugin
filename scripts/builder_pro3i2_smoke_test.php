<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro3i2_smoke_test.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_admin.php';

$basePath = dirname(__DIR__);
$failures = 0;

function bp3i2_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp3i2_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp3i2_check(bool $condition, string $message): void
{
    $condition ? bp3i2_pass($message) : bp3i2_fail($message);
}

function bp3i2_find_first(array $element, string $type): ?array
{
    if (($element['type'] ?? '') === $type) {
        return $element;
    }
    foreach (($element['children'] ?? []) as $child) {
        if (!is_array($child)) {
            continue;
        }
        $found = bp3i2_find_first($child, $type);
        if ($found !== null) {
            return $found;
        }
    }

    return null;
}

$sample = builder_pro_seed_page_json('home');
$render = builder_pro_render_page($sample, ['builder_pro_preview' => true]);
$html = (string)($render['html'] ?? '');

bp3i2_check(($render['ok'] ?? false) === true, 'preview render succeeds');
bp3i2_check(str_contains($html, 'data-sbp-node-id='), 'preview HTML contains data-sbp-node-id');
bp3i2_check(str_contains($html, 'data-sbp-node-type='), 'preview HTML contains data-sbp-node-type');
bp3i2_check(str_contains($html, 'data-sbp-editable="1"'), 'preview HTML contains data-sbp-editable marker');
foreach (['heading', 'text', 'button', 'logo', 'nav_item', 'footer'] as $type) {
    bp3i2_check(str_contains($html, 'data-sbp-node-type="' . $type . '"'), 'preview metadata includes ' . $type . ' elements');
}

$js = file_get_contents($basePath . '/public/assets/js/builder-pro.js') ?: '';
$builderPage = file_get_contents($basePath . '/public/admin/builder-pro.php') ?: '';
$apiPage = file_get_contents($basePath . '/public/admin/builder-pro-api.php') ?: '';
$previewPage = file_get_contents($basePath . '/public/admin/builder-pro-preview.php') ?: '';
$previewCss = builder_pro_preview_css();

bp3i2_check(str_contains($previewPage, '/assets/js/builder-pro.js'), 'preview route loads Builder Pro click bridge script');
bp3i2_check(str_contains($previewPage, "script-src 'self'"), 'preview route keeps CSP self script policy');
bp3i2_check(str_contains($builderPage, 'sandbox="allow-same-origin allow-scripts"'), 'preview iframe allows same-origin script bridge');
bp3i2_check(str_contains($js, "closest('[data-sbp-inline-editable=\"1\"], [data-sbp-editable=\"1\"], [data-sbp-node-id]')"), 'iframe click handler attaches to editable node metadata');
bp3i2_check(str_contains($js, 'sbp-node-selected'), 'preview sends sbp-node-selected messages');
bp3i2_check(str_contains($js, 'sbp-preview-ready'), 'preview sends ready handshake to parent');
bp3i2_check(str_contains($js, 'addEventListener(\'message\'') && str_contains($js, 'event.origin && event.origin !== window.location.origin'), 'parent validates same-origin postMessage events');
bp3i2_check(!str_contains($js, 'event.source !== frame.contentWindow'), 'parent does not hard-reject refreshed iframe messages by strict WindowProxy equality');
bp3i2_check(str_contains($js, 'selectElement(data.nodeId') && str_contains($js, "showTab('content')"), 'parent selection switches inspector to Content tab');
bp3i2_check(str_contains($js, 'function savePrimaryAction') && str_contains($js, "api('save_node'"), 'primary Save button can save the selected node');
bp3i2_check(str_contains($apiPage, "'save_node'") && str_contains($apiPage, 'builder_pro_api_save_node'), 'Builder Pro API exposes save_node action');
bp3i2_check(str_contains($builderPage, 'data-bp-selected-label') && str_contains($builderPage, 'data-bp-selected-meta'), 'selected element header hooks exist');
bp3i2_check(str_contains($builderPage, 'data-bp-field="settings.content.text"'), 'content text field hook exists');
bp3i2_check(str_contains($builderPage, 'data-bp-field="settings.content.button_url"'), 'button URL field hook exists');
bp3i2_check(str_contains($previewCss, 'cursor: pointer') && str_contains($previewCss, '.sbp-editor-preview .sbp-selected'), 'preview CSS marks editable/selected elements without permanent heavy outlines');

$missing = builder_pro_admin_save_node('home', '', json_encode(['name' => 'Missing'], JSON_THROW_ON_ERROR));
bp3i2_check(($missing['ok'] ?? true) === false, 'save_node rejects missing node id');

$heading = bp3i2_find_first($sample['tree'], 'heading');
$button = bp3i2_find_first($sample['tree'], 'button');
if (builder_pro_table_available() && $heading !== null && $button !== null) {
    try {
        db()->beginTransaction();
        builder_pro_save_page('home', $sample, 'draft');

        $headingPatch = json_encode(['settings' => ['content' => ['text' => 'Click Edit Smoke Heading']]], JSON_THROW_ON_ERROR);
        $headingSave = builder_pro_admin_save_node('home', (string)$heading['id'], $headingPatch);
        bp3i2_check(($headingSave['ok'] ?? false) && (($headingSave['node']['settings']['content']['text'] ?? '') === 'Click Edit Smoke Heading'), 'save_node persists selected heading text in rollback transaction');

        $unsafePatch = json_encode(['settings' => ['content' => ['button_url' => 'javascript:alert(1)']]], JSON_THROW_ON_ERROR);
        $unsafeSave = builder_pro_admin_save_node('home', (string)$button['id'], $unsafePatch);
        bp3i2_check(($unsafeSave['ok'] ?? true) === false, 'save_node rejects unsafe selected element URL patch');
        bp3i2_check(!($unsafeSave['saved'] ?? false), 'unsafe selected element patch is not saved');

        db()->rollBack();
    } catch (Throwable) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        bp3i2_fail('save_node rollback transaction checks completed');
    }
} else {
    bp3i2_pass('save_node rollback persistence checks skipped because builder_pages storage or editable seed nodes are unavailable');
}

bp3i2_check(is_file($basePath . '/docs/builder_pro_click_edit_repair.md'), 'click-to-edit repair docs exist');
bp3i2_check(is_file($basePath . '/app/license_api.php'), 'license API file remains present');
bp3i2_check(!is_file($basePath . '/public/admin/visual-builder.php'), 'old CMS-9 visual builder file is not restored');

if ($failures > 0) {
    echo "FAIL Builder-Pro-3I2 smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-3I2 smoke test completed.\n";
