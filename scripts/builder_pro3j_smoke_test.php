<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro3j_smoke_test.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_admin.php';

$basePath = dirname(__DIR__);
$failures = 0;

function bp3j_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp3j_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp3j_check(bool $condition, string $message): void
{
    $condition ? bp3j_pass($message) : bp3j_fail($message);
}

function bp3j_first_by_type(array $element, string $type): ?array
{
    if (($element['type'] ?? '') === $type) {
        return $element;
    }
    foreach (($element['children'] ?? []) as $child) {
        if (!is_array($child)) {
            continue;
        }
        $found = bp3j_first_by_type($child, $type);
        if ($found !== null) {
            return $found;
        }
    }

    return null;
}

$sample = builder_pro_seed_page_json('home');
$render = builder_pro_render_page($sample, ['builder_pro_preview' => true]);
$html = (string)($render['html'] ?? '');
$publicRender = builder_pro_render_page($sample);
$publicHtml = (string)($publicRender['html'] ?? '');

bp3j_check(($render['ok'] ?? false) === true, 'preview renderer succeeds');
bp3j_check(str_contains($html, 'data-sbp-content-field="text"'), 'renderer output contains text field markers');
bp3j_check(str_contains($html, 'data-sbp-content-field="button_text"'), 'renderer output contains button text field markers');
bp3j_check(str_contains($html, 'data-sbp-content-field="tagline"'), 'renderer output contains logo tagline field markers');
bp3j_check(str_contains($html, 'data-sbp-inline-editable="1"'), 'renderer output contains inline editable markers');
bp3j_check(!str_contains($publicHtml, 'data-sbp-inline-editable="1"') && !str_contains($publicHtml, 'data-sbp-content-field='), 'non-preview renderer omits inline editing markers');

$js = file_get_contents($basePath . '/public/assets/js/builder-pro.js') ?: '';
$previewCss = builder_pro_preview_css();
$builderPage = file_get_contents($basePath . '/public/admin/builder-pro.php') ?: '';

bp3j_check(str_contains($js, 'contenteditable') && str_contains($js, 'focusEditableField'), 'preview JS handles contenteditable focus');
bp3j_check(str_contains($js, "addEventListener('input'") && str_contains($js, 'postInlineUpdate'), 'preview JS handles contenteditable input events');
bp3j_check(str_contains($js, 'sbp-inline-field-updated'), 'preview JS sends sbp-inline-field-updated messages');
bp3j_check(str_contains($js, "data.type === 'sbp-inline-field-updated'"), 'parent JS handles sbp-inline-field-updated');
bp3j_check(str_contains($js, 'updateElementContentField'), 'parent JS updates local JSON from inline edits');
bp3j_check(str_contains($js, 'syncSidebarContentField'), 'parent JS syncs sidebar fields from inline edits');
bp3j_check(str_contains($js, 'sbp-apply-preview-patch'), 'parent JS sends sbp-apply-preview-patch to iframe');
bp3j_check(str_contains($js, "data.type === 'sbp-apply-preview-patch'") || str_contains($js, "data.type === 'sbp-apply-preview-patch' ||"), 'preview JS handles sbp-apply-preview-patch');
bp3j_check(str_contains($js, 'contentFieldFromPath') && str_contains($js, 'sendLivePreviewPatch(element, contentFieldFromPath'), 'sidebar field input handler updates preview live');
bp3j_check(str_contains($js, 'function savePrimaryAction') && str_contains($js, 'await saveSelectedNode()'), 'Save Element uses save_node when selected node is active');
bp3j_check(str_contains($js, 'insertText') && str_contains($js, "getData('text/plain')"), 'pasted HTML is stripped to plain text');
bp3j_check(str_contains($builderPage, 'This element can be edited in Advanced JSON for now.'), 'unsupported node message hook exists');
bp3j_check(str_contains($previewCss, '[data-sbp-inline-editable="1"]') && str_contains($previewCss, 'caret-color'), 'preview CSS includes inline editing cues');

$heading = bp3j_first_by_type($sample['tree'], 'heading');
if (builder_pro_table_available() && $heading !== null) {
    try {
        db()->beginTransaction();
        builder_pro_save_page('home', $sample, 'draft');

        $safePatch = json_encode(['settings' => ['content' => ['text' => 'Inline Smoke Heading']]], JSON_THROW_ON_ERROR);
        $safeSave = builder_pro_admin_save_node('home', (string)$heading['id'], $safePatch);
        bp3j_check(($safeSave['ok'] ?? false) && (($safeSave['node']['settings']['content']['text'] ?? '') === 'Inline Smoke Heading'), 'save_node persists patched heading text in rollback transaction');

        $unsafePatch = json_encode(['settings' => ['content' => ['text' => '<script>alert(1)</script>']]], JSON_THROW_ON_ERROR);
        $unsafeSave = builder_pro_admin_save_node('home', (string)$heading['id'], $unsafePatch);
        bp3j_check(($unsafeSave['ok'] ?? true) === false, 'unsafe inline value with script tag is rejected');
        bp3j_check(!($unsafeSave['saved'] ?? false), 'unsafe inline value is not persisted');

        db()->rollBack();
    } catch (Throwable) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        bp3j_fail('save_node rollback inline edit checks completed');
    }
} else {
    bp3j_pass('save_node rollback inline edit checks skipped because builder_pages storage or heading node is unavailable');
}

bp3j_check(is_file($basePath . '/docs/builder_pro_inline_editing.md'), 'inline editing docs exist');
bp3j_check(is_file($basePath . '/app/license_api.php'), 'license API file remains present');
bp3j_check(!is_file($basePath . '/public/admin/visual-builder.php'), 'old CMS-9 visual builder file is not restored');

if ($failures > 0) {
    echo "FAIL Builder-Pro-3J smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-3J smoke test completed.\n";
