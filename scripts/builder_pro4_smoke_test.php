<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro4_smoke_test.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_admin.php';

$basePath = dirname(__DIR__);
$failures = 0;

function bp4_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp4_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp4_check(bool $condition, string $message): void
{
    $condition ? bp4_pass($message) : bp4_fail($message);
}

function bp4_first_by_type(array $element, string $type): ?array
{
    if (($element['type'] ?? '') === $type) {
        return $element;
    }
    foreach (($element['children'] ?? []) as $child) {
        if (!is_array($child)) {
            continue;
        }
        $found = bp4_first_by_type($child, $type);
        if ($found !== null) {
            return $found;
        }
    }

    return null;
}

function bp4_first_parent_with_siblings(array $element, string $firstType, string $secondType): ?array
{
    $children = is_array($element['children'] ?? null) ? $element['children'] : [];
    $first = null;
    $second = null;
    foreach ($children as $child) {
        if (!is_array($child)) {
            continue;
        }
        if (($child['type'] ?? '') === $firstType && $first === null) {
            $first = $child;
        }
        if (($child['type'] ?? '') === $secondType && $second === null) {
            $second = $child;
        }
    }
    if ($first !== null && $second !== null) {
        return ['parent' => $element, 'first' => $first, 'second' => $second];
    }
    foreach ($children as $child) {
        if (!is_array($child)) {
            continue;
        }
        $found = bp4_first_parent_with_siblings($child, $firstType, $secondType);
        if ($found !== null) {
            return $found;
        }
    }

    return null;
}

$builderPage = file_get_contents($basePath . '/public/admin/builder-pro.php') ?: '';
$apiPage = file_get_contents($basePath . '/public/admin/builder-pro-api.php') ?: '';
$js = file_get_contents($basePath . '/public/assets/js/builder-pro.js') ?: '';
$css = file_get_contents($basePath . '/public/assets/css/builder-pro.css') ?: '';

bp4_check(str_contains($builderPage, 'draggable="true"') && str_contains($builderPage, 'data-sbp-widget-type'), 'draggable widget card hooks exist');
$widgetLabels = [
    'section' => 'Section',
    'container' => 'Container',
    'grid' => 'Grid',
    'column' => 'Column',
    'heading' => 'Heading',
    'text' => 'Text',
    'image' => 'Image',
    'button' => 'Button',
    'feature_grid' => 'Feature Grid',
    'pricing' => 'Pricing',
    'faq' => 'FAQ',
    'cta' => 'CTA',
    'code_snippet' => 'Code Snippet',
];
foreach ($widgetLabels as $widget => $label) {
    bp4_check(str_contains($builderPage, "'" . $label . "'") || str_contains($builderPage, '"' . $label . '"'), 'widget palette includes type: ' . $widget);
}
bp4_check(str_contains($apiPage, "'add_node'") && str_contains($apiPage, 'builder_pro_api_add_node'), 'add_node API action exists');
bp4_check(str_contains($apiPage, "'move_node'") && str_contains($apiPage, 'builder_pro_api_move_node'), 'move_node API action exists');
bp4_check(function_exists('builder_pro_allowed_child_types'), 'allowed child type helper exists');
bp4_check(function_exists('builder_pro_can_contain_child'), 'child placement helper exists');
bp4_check(function_exists('builder_pro_generate_node_id'), 'node id generator helper exists');
bp4_check(builder_pro_can_contain_child('section', 'heading'), 'valid heading inside section/container is allowed');
bp4_check(builder_pro_can_contain_child('container', 'heading'), 'valid heading inside container is allowed');
bp4_check(builder_pro_can_contain_child('page_content', 'section'), 'valid section inside page_content is allowed');
bp4_check(!builder_pro_can_contain_child('heading', 'section'), 'invalid section inside heading is rejected by helper');

$invalid = builder_pro_seed_page_json('home');
$heading = bp4_first_by_type($invalid['tree'], 'heading');
if ($heading !== null) {
    $badSection = builder_pro_default_element('section');
    $patched = builder_pro_admin_patch_node($invalid['tree'], (string)$heading['id'], ['settings' => ['content' => []]]);
    $badNode = builder_pro_admin_find_node($invalid['tree'], (string)$heading['id']);
    $badNode['children'] = [$badSection];
    // Recreate a minimal invalid node directly for validator coverage.
    $errors = builder_pro_validate_element($badNode, 'bad_heading');
    bp4_check($patched && $errors !== [], 'invalid child placement is rejected');
} else {
    bp4_fail('invalid child placement fixture was available');
}

$sample = builder_pro_seed_page_json('home');
$pageContent = bp4_first_by_type($sample['tree'], 'page_content');
$section = bp4_first_by_type($sample['tree'], 'section');
$container = bp4_first_by_type($sample['tree'], 'container');
$siblings = bp4_first_parent_with_siblings($sample['tree'], 'heading', 'text');

if (builder_pro_table_available() && $section !== null && $container !== null && $siblings !== null) {
    try {
        db()->beginTransaction();
        builder_pro_save_page('home', $sample, 'draft');

        $add = builder_pro_admin_add_node('home', (string)$section['id'], 'heading');
        bp4_check(($add['ok'] ?? false) && ($add['saved'] ?? false) && (($add['node']['type'] ?? '') === 'heading'), 'add_node can add heading in rollback transaction');
        $createdPage = is_array($add['page'] ?? null) ? $add['page'] : [];
        bp4_check($createdPage !== [] && builder_pro_validate_page_json($createdPage) === [], 'newly added node validates in full JSON');

        $move = builder_pro_admin_move_node('home', (string)$siblings['second']['id'], (string)$siblings['parent']['id'], 'before', (string)$siblings['first']['id']);
        bp4_check(($move['ok'] ?? false) && ($move['saved'] ?? false), 'move_node can reorder sibling nodes in rollback transaction');

        $cycle = builder_pro_admin_move_node('home', (string)$section['id'], (string)$container['id'], 'end');
        bp4_check(($cycle['ok'] ?? true) === false, 'cyclic move is rejected');

        db()->rollBack();
    } catch (Throwable) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        bp4_fail('add_node/move_node rollback checks completed');
    }
} else {
    bp4_pass('add_node/move_node rollback checks skipped because builder_pages storage or seed nodes are unavailable');
}

bp4_check(str_contains($js, 'onTreeDragStart') && str_contains($js, 'onTreeDrop') && str_contains($js, 'data-bp-drag-handle'), 'Navigator drag hooks exist in JS');
bp4_check(str_contains($js, 'application/x-sbp-widget-type') && str_contains($js, 'addWidgetToParent'), 'widget drag hooks exist in JS');
bp4_check(str_contains($builderPage, 'data-bp-selected-drop-zone') && str_contains($js, 'data-bp-selected-drop-zone'), 'selected parent drop zone exists');
bp4_check(str_contains($js, 'data-bp-add-widget') || str_contains($js, '[data-sbp-widget-type]'), 'add-to-selected fallback exists');
bp4_check(str_contains($js, 'await refreshPreview()') && str_contains($js, "api('add_node'") && str_contains($js, "api('move_node'"), 'preview refresh after add/move hook exists');
bp4_check(str_contains($js, 'sbp-inline-field-updated') && str_contains($js, 'sbp-apply-preview-patch'), 'Builder-Pro-3J click/inline edit hooks still exist');
bp4_check(str_contains($css, 'is-drop-target') && str_contains($css, '.sbp-drag-handle'), 'drag/drop UI styles exist');
bp4_check(is_file($basePath . '/docs/builder_pro_dragdrop.md'), 'drag/drop docs exist');
bp4_check(is_file($basePath . '/app/license_api.php'), 'license API file remains present');
bp4_check(!is_file($basePath . '/public/admin/visual-builder.php'), 'old CMS-9 visual builder file is not restored');

if ($failures > 0) {
    echo "FAIL Builder-Pro-4 smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-4 smoke test completed.\n";
