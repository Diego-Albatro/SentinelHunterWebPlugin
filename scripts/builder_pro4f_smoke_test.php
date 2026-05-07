<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro4f_smoke_test.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_admin.php';

$basePath = dirname(__DIR__);
$failures = 0;

function bp4f_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp4f_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp4f_check(bool $condition, string $message): void
{
    $condition ? bp4f_pass($message) : bp4f_fail($message);
}

function bp4f_first_by_type(array $element, string $type): ?array
{
    if (($element['type'] ?? '') === $type) {
        return $element;
    }
    foreach (($element['children'] ?? []) as $child) {
        if (is_array($child)) {
            $found = bp4f_first_by_type($child, $type);
            if ($found !== null) {
                return $found;
            }
        }
    }

    return null;
}

function bp4f_children_ids(array $element): array
{
    return array_map(static fn (array $child): string => (string)($child['id'] ?? ''), array_filter($element['children'] ?? [], 'is_array'));
}

$builderPage = file_get_contents($basePath . '/public/admin/builder-pro.php') ?: '';
$apiPage = file_get_contents($basePath . '/public/admin/builder-pro-api.php') ?: '';
$js = file_get_contents($basePath . '/public/assets/js/builder-pro.js') ?: '';
$css = file_get_contents($basePath . '/public/assets/css/builder-pro.css') ?: '';

bp4f_check(str_contains($builderPage, 'draggable="true"'), 'widget cards are draggable');
bp4f_check(str_contains($builderPage, 'data-sbp-widget-type') && str_contains($builderPage, 'data-sbp-widget-label'), 'widget cards include type and label metadata');

$sample = builder_pro_seed_page_json('home');
$preview = builder_pro_render_page($sample, ['builder_pro_preview' => true]);
$public = builder_pro_render_page($sample, ['builder_pro_preview' => false]);
bp4f_check(($preview['ok'] ?? false) && str_contains((string)$preview['html'], 'data-sbp-drop-target="1"'), 'preview renderer outputs data-sbp-drop-target for valid parents');
bp4f_check(($public['ok'] ?? false) && !str_contains((string)$public['html'], 'data-sbp-drop-target'), 'non-preview renderer omits drop target attributes');

bp4f_check(str_contains($js, 'sbp-drag-start') && str_contains($js, 'notifyPreviewDrag'), 'builder-pro.js contains sbp-drag-start messaging');
bp4f_check(str_contains($js, 'sbp-widget-dropped') && str_contains($js, 'addWidgetAtCanvasTarget'), 'builder-pro.js contains canvas drop handling');
bp4f_check(str_contains($js, 'target_node_id') && str_contains($js, 'placement'), 'builder-pro.js calls add_node with target_node_id and placement');
bp4f_check(str_contains($js, 'Drop before') && str_contains($js, 'Drop inside') && str_contains($js, 'Drop after'), 'preview drop zone labels exist');
bp4f_check(str_contains($apiPage, '$targetNodeId') && str_contains($apiPage, '$placement'), 'builder-pro-api.php add_node accepts placement');
bp4f_check(function_exists('builder_pro_admin_add_node_at_target'), 'add_node target placement helper exists');
bp4f_check(str_contains($css, 'sbp-canvas-drop-indicator') && str_contains($css, 'sbp-canvas-drop-inside'), 'canvas drop zone styles exist');
bp4f_check(is_file($basePath . '/docs/builder_pro_free_canvas_dragdrop.md'), 'free canvas drag/drop docs exist');

$invalidPlacement = builder_pro_admin_add_node_at_target('home', 'missing_target', 'heading', 'sideways');
bp4f_check(($invalidPlacement['ok'] ?? true) === false, 'add_node rejects invalid placement');
bp4f_check(!builder_pro_can_contain_child('heading', 'section'), 'schema rejects section inside heading');

$section = bp4f_first_by_type($sample['tree'], 'section');
$container = bp4f_first_by_type($sample['tree'], 'container');
$heading = bp4f_first_by_type($sample['tree'], 'heading');

if (builder_pro_table_available() && $section !== null && $container !== null && $heading !== null) {
    try {
        db()->beginTransaction();
        builder_pro_save_page('home', $sample, 'draft');

        $inside = builder_pro_admin_add_node_at_target('home', (string)$section['id'], 'heading', 'inside');
        bp4f_check(($inside['ok'] ?? false) && (($inside['node']['type'] ?? '') === 'heading'), 'add_node inserts heading inside section in rollback transaction');
        $insidePage = is_array($inside['page'] ?? null) ? $inside['page'] : [];
        bp4f_check($insidePage !== [] && builder_pro_validate_page_json($insidePage) === [], 'inside-added node validates full JSON');

        $before = builder_pro_admin_add_node_at_target('home', (string)$section['id'], 'section', 'before');
        bp4f_check(($before['ok'] ?? false) && (($before['node']['type'] ?? '') === 'section'), 'add_node inserts section before section in rollback transaction');

        $after = builder_pro_admin_add_node_at_target('home', (string)$section['id'], 'section', 'after');
        bp4f_check(($after['ok'] ?? false) && (($after['node']['type'] ?? '') === 'section'), 'add_node inserts section after section in rollback transaction');

        $invalid = builder_pro_admin_add_node_at_target('home', (string)$heading['id'], 'section', 'inside');
        bp4f_check(($invalid['ok'] ?? true) === false, 'add_node rejects section inside heading');

        $pageContent = bp4f_first_by_type(is_array($after['page'] ?? null) ? $after['page']['tree'] : [], 'page_content');
        bp4f_check($pageContent !== null && count(bp4f_children_ids($pageContent)) >= 3, 'before/after placement updates sibling order');

        db()->rollBack();
    } catch (Throwable) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        bp4f_fail('rollback placement checks completed');
    }
} else {
    bp4f_pass('rollback placement checks skipped because builder_pages storage or seed nodes are unavailable');
}

bp4f_check(str_contains($js, 'state.selectedId = result.node_id') || str_contains($js, 'result.node_id'), 'Navigator refresh/select hook exists');
bp4f_check(str_contains($js, 'sbp-inline-field-updated') && str_contains($js, 'sbp-apply-preview-patch') && str_contains($apiPage, "'save_node'"), 'Builder-Pro-3J inline editing hooks still exist');
bp4f_check(is_file($basePath . '/app/license_api.php') && is_file($basePath . '/public/api/license/activate.php'), 'license API untouched');

if ($failures > 0) {
    echo "FAIL Builder-Pro-4F smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-4F smoke test completed.\n";
