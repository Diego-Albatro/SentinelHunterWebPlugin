<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro3i_smoke_test.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_admin.php';

$basePath = dirname(__DIR__);
$failures = 0;

function bp3i_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp3i_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp3i_check(bool $condition, string $message): void
{
    $condition ? bp3i_pass($message) : bp3i_fail($message);
}

function bp3i_collect_first_by_type(array $element, string $type): ?array
{
    if (($element['type'] ?? '') === $type) {
        return $element;
    }
    foreach (($element['children'] ?? []) as $child) {
        if (!is_array($child)) {
            continue;
        }
        $found = bp3i_collect_first_by_type($child, $type);
        if ($found !== null) {
            return $found;
        }
    }

    return null;
}

$sample = builder_pro_seed_page_json('home');
$previewRender = builder_pro_render_page($sample, ['builder_pro_preview' => true]);
$previewHtml = (string)($previewRender['html'] ?? '');
bp3i_check(($previewRender['ok'] ?? false) === true && str_contains($previewHtml, 'data-sbp-node-id='), 'rendered preview contains data-sbp-node-id attributes in preview mode');
bp3i_check(str_contains($previewHtml, 'data-sbp-node-type='), 'rendered preview contains data-sbp-node-type attributes in preview mode');
bp3i_check(str_contains($previewHtml, 'data-sbp-editable="1"'), 'rendered preview contains editable marker attributes in preview mode');

$publicRender = builder_pro_render_page($sample);
bp3i_check(!str_contains((string)($publicRender['html'] ?? ''), 'data-sbp-node-id='), 'non-preview renderer omits editor metadata');

$js = file_get_contents($basePath . '/public/assets/js/builder-pro.js') ?: '';
$api = file_get_contents($basePath . '/public/admin/builder-pro-api.php') ?: '';
$builderPage = file_get_contents($basePath . '/public/admin/builder-pro.php') ?: '';
$previewRoute = file_get_contents($basePath . '/public/admin/builder-pro-preview.php') ?: '';
$previewCss = builder_pro_preview_css();

bp3i_check(str_contains($js, 'sbp-node-selected') && str_contains($js, 'addEventListener(\'message\''), 'builder-pro.js contains postMessage listener for sbp-node-selected');
bp3i_check(str_contains($js, "api('save_node'") && str_contains($js, 'data-bp-save-node'), 'builder-pro.js contains save_node request logic');
bp3i_check(str_contains($api, "'save_node'") && str_contains($api, 'builder_pro_api_save_node'), 'builder-pro-api.php supports save_node action');
bp3i_check(function_exists('builder_pro_admin_find_node'), 'recursive find node helper exists');
bp3i_check(function_exists('builder_pro_admin_patch_node'), 'recursive patch node helper exists');
bp3i_check(str_contains($previewRoute, '/assets/js/builder-pro.js') && str_contains($previewRoute, "script-src 'self'"), 'preview route loads CSP-safe click selection script');
bp3i_check(str_contains($builderPage, 'sandbox="allow-same-origin allow-scripts"'), 'preview iframe allows same-origin Builder Pro click script');

$missing = builder_pro_admin_save_node('home', '', json_encode(['name' => 'Missing'], JSON_THROW_ON_ERROR));
bp3i_check(($missing['ok'] ?? true) === false, 'save_node rejects missing node id');

$button = bp3i_collect_first_by_type($sample['tree'], 'button');
if ($button !== null && builder_pro_table_available()) {
    try {
        db()->beginTransaction();
        $saveSeed = builder_pro_save_page('home', $sample, 'draft');
        $nodeId = (string)$button['id'];
        $safePatch = json_encode(['settings' => ['content' => ['button_text' => 'Smoke Saved', 'button_url' => '/contact.php']]], JSON_THROW_ON_ERROR);
        $safeSave = builder_pro_admin_save_node('home', $nodeId, $safePatch);
        bp3i_check(($safeSave['ok'] ?? false) && ($safeSave['saved'] ?? false) && (($safeSave['node']['settings']['content']['button_text'] ?? '') === 'Smoke Saved'), 'save_node saves selected node in rollback transaction');

        $unsafePatch = json_encode(['settings' => ['content' => ['button_text' => 'Unsafe', 'button_url' => 'javascript:alert(1)']]], JSON_THROW_ON_ERROR);
        $unsafeSave = builder_pro_admin_save_node('home', $nodeId, $unsafePatch);
        bp3i_check(($unsafeSave['ok'] ?? true) === false, 'save_node rejects unsafe URL patch');
        bp3i_check(!($unsafeSave['saved'] ?? false), 'save_node validates full JSON before save');

        db()->rollBack();
    } catch (Throwable) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        bp3i_fail('save_node rollback transaction checks completed');
    }
} else {
    bp3i_pass('save_node rollback transaction skipped because storage table or button node is unavailable');
}

bp3i_check(str_contains($builderPage, 'data-bp-tab="content"') && str_contains($builderPage, 'data-bp-selected-label'), 'Content tab inspector hooks exist');
bp3i_check(str_contains($builderPage, 'data-bp-tab="elements"') && str_contains($builderPage, 'data-bp-elements-palette') && str_contains($builderPage, 'data-bp-widget-card'), 'Elements tab/widget palette hooks exist');
bp3i_check(str_contains($builderPage, 'data-bp-tab="navigator"') && str_contains($builderPage, 'data-bp-tree'), 'Navigator tab/tree hooks exist');
bp3i_check(str_contains($previewCss, '.sbp-editor-preview .sbp-el:hover') && str_contains($previewCss, '.sbp-selected'), 'preview CSS hover/selected rules exist');
bp3i_check(str_contains($previewCss, 'outline: 1px solid transparent') && !str_contains($previewCss, '.sbp-editor-preview .sbp-el {outline: 2px solid'), 'preview CSS does not always show heavy outlines by default');
bp3i_check(is_file($basePath . '/docs/builder_pro_click_edit.md'), 'click-to-edit docs exist');
bp3i_check(is_file($basePath . '/app/license_api.php'), 'license API file remains present');
bp3i_check(!is_file($basePath . '/public/admin/visual-builder.php'), 'old CMS-9 visual builder file is not restored');

if ($failures > 0) {
    echo "FAIL Builder-Pro-3I smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-3I smoke test completed.\n";
