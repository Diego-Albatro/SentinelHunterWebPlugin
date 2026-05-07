<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro4g_smoke_test.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_admin.php';

$basePath = dirname(__DIR__);
$failures = 0;

function bp4g_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp4g_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp4g_check(bool $condition, string $message): void
{
    $condition ? bp4g_pass($message) : bp4g_fail($message);
}

function bp4g_first_by_type(array $element, string $type): ?array
{
    if (($element['type'] ?? '') === $type) {
        return $element;
    }
    foreach (($element['children'] ?? []) as $child) {
        if (is_array($child)) {
            $found = bp4g_first_by_type($child, $type);
            if ($found !== null) {
                return $found;
            }
        }
    }

    return null;
}

function bp4g_render_widget(array $node): array
{
    $section = builder_pro_default_element('section');
    $section['id'] = 'section_smoke_' . strtolower((string)($node['type'] ?? 'node'));
    $section['children'] = [$node];
    $pageContent = builder_pro_default_element('page_content');
    $pageContent['id'] = 'page_content_smoke';
    $pageContent['children'] = [$section];
    $page = builder_pro_default_page_schema();
    $page['tree']['id'] = 'page_smoke';
    $page['tree']['children'] = [$pageContent];

    return builder_pro_render_page($page, ['builder_pro_preview' => true]);
}

$builderPage = file_get_contents($basePath . '/public/admin/builder-pro.php') ?: '';
$apiPage = file_get_contents($basePath . '/public/admin/builder-pro-api.php') ?: '';
$js = file_get_contents($basePath . '/public/assets/js/builder-pro.js') ?: '';
$css = file_get_contents($basePath . '/public/assets/css/builder-pro.css') ?: '';

$heading = builder_pro_default_element('heading');
$text = builder_pro_default_element('text');
$button = builder_pro_default_element('button');
$image = builder_pro_default_element('image');

bp4g_check(($heading['settings']['content']['text'] ?? '') === 'New Heading', 'default heading element has visible text');
bp4g_check(($text['settings']['content']['text'] ?? '') === 'Add your paragraph text here.', 'default text element has visible paragraph text');
bp4g_check(($button['settings']['content']['button_text'] ?? '') === 'Button', 'default button element has visible button text');
bp4g_check(array_key_exists('image_path', $image['settings']['content'] ?? []) && ($image['settings']['content']['image_path'] ?? null) === '', 'default image element has empty image path for placeholder rendering');

$headingRender = bp4g_render_widget($heading);
$textRender = bp4g_render_widget($text);
$buttonRender = bp4g_render_widget($button);
$imageRender = bp4g_render_widget($image);
bp4g_check(($headingRender['ok'] ?? false) && str_contains((string)$headingRender['html'], 'New Heading'), 'added heading does not render as empty line');
bp4g_check(($textRender['ok'] ?? false) && str_contains((string)$textRender['html'], 'Add your paragraph text here.'), 'added text renders readable paragraph text');
bp4g_check(($buttonRender['ok'] ?? false) && str_contains((string)$buttonRender['html'], '>Button<'), 'added button renders visible button text');
bp4g_check(($imageRender['ok'] ?? false) && str_contains((string)$imageRender['html'], 'Image Placeholder') && !str_contains((string)$imageRender['html'], '<img'), 'default image element renders placeholder when image_path missing');
bp4g_check(!str_contains((string)$imageRender['html'], 'src=""') && !str_contains((string)$imageRender['html'], '/assets/img/placeholder.png'), 'added image does not render broken img src');

$feature = builder_pro_admin_default_widget_node('feature_grid');
$pricing = builder_pro_admin_default_widget_node('pricing');
$faq = builder_pro_admin_default_widget_node('faq');
$cta = builder_pro_admin_default_widget_node('cta');
$code = builder_pro_admin_default_widget_node('code_snippet');
bp4g_check(is_array($feature) && str_contains((string)(bp4g_render_widget($feature)['html'] ?? ''), 'sbp-feature-grid'), 'default feature_grid renders card-like output');
bp4g_check(is_array($pricing) && str_contains((string)(bp4g_render_widget($pricing)['html'] ?? ''), 'sbp-pricing-grid'), 'default pricing renders pricing-like output');
bp4g_check(is_array($faq) && str_contains((string)(bp4g_render_widget($faq)['html'] ?? ''), 'sbp-faq-list'), 'default faq renders FAQ-like output');
bp4g_check(is_array($cta) && str_contains((string)(bp4g_render_widget($cta)['html'] ?? ''), 'Ready to strengthen your security review?'), 'default cta renders CTA-like output');
bp4g_check(is_array($code) && str_contains((string)(bp4g_render_widget($code)['html'] ?? ''), '<pre><code'), 'default code snippet renders escaped code block');

bp4g_check(str_contains((string)$headingRender['html'], 'data-sbp-content-field="text"') && str_contains((string)$headingRender['html'], 'data-sbp-inline-editable="1"'), 'renderer preserves inline editing markers for new heading');
bp4g_check(str_contains((string)$buttonRender['html'], 'data-sbp-content-field="button_text"') && str_contains((string)$textRender['html'], 'data-sbp-inline-editable="1"'), 'renderer preserves inline editing markers for new button/text');
bp4g_check(str_contains($css, '.sbp-selected-actions') && str_contains($css, '.sbp-button-danger'), 'builder-pro.css contains delete/block toolbar rules');
bp4g_check(str_contains($css, '.sbp-builder-image-placeholder') && str_contains($css, '.sbp-empty-placeholder'), 'builder-pro.css contains inserted widget placeholder rules');
bp4g_check(str_contains($js, "api('delete_node'") && str_contains($js, 'Delete this block?'), 'builder-pro.js contains delete_node call');
bp4g_check(str_contains($apiPage, "'delete_node'") && str_contains($apiPage, 'builder_pro_api_delete_node'), 'builder-pro-api.php supports delete_node');
bp4g_check(str_contains($builderPage, 'data-bp-delete-node') && str_contains($builderPage, 'Delete Block'), 'builder shell exposes Delete Block control');

$sample = builder_pro_seed_page_json('home');
$rootDelete = builder_pro_admin_delete_node('home', (string)($sample['tree']['id'] ?? ''));
bp4g_check(($rootDelete['ok'] ?? true) === false, 'delete_node rejects root page deletion');
$globalHeader = bp4g_first_by_type($sample['tree'], 'global_header');
if ($globalHeader !== null) {
    $globalDelete = builder_pro_admin_delete_node('home', (string)$globalHeader['id']);
    bp4g_check(($globalDelete['ok'] ?? true) === false, 'delete_node rejects global_header/global_footer deletion unless explicitly allowed');
} else {
    bp4g_pass('global header delete rejection skipped because seed has no global header');
}

if (builder_pro_table_available()) {
    try {
        db()->beginTransaction();
        builder_pro_save_page('home', $sample, 'draft');
        $section = bp4g_first_by_type($sample['tree'], 'section');
        if ($section === null) {
            bp4g_fail('normal heading delete fixture was available');
        } else {
            $add = builder_pro_admin_add_node('home', (string)$section['id'], 'heading');
            $nodeId = (string)($add['node_id'] ?? '');
            $delete = builder_pro_admin_delete_node('home', $nodeId);
            bp4g_check(($add['ok'] ?? false) && ($delete['ok'] ?? false), 'delete_node can delete a normal heading in rollback transaction');
            $deletedPage = is_array($delete['page'] ?? null) ? $delete['page'] : [];
            bp4g_check($deletedPage !== [] && builder_pro_validate_page_json($deletedPage) === [] && builder_pro_admin_find_node($deletedPage['tree'], $nodeId) === null, 'JSON validates after deletion');
        }
        db()->rollBack();
    } catch (Throwable) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        bp4g_fail('delete_node rollback check completed');
    }
} else {
    bp4g_pass('delete_node rollback check skipped because builder_pages storage is unavailable');
}

bp4g_check(str_contains($js, 'sbp-drag-start') && str_contains($js, 'sbp-widget-dropped') && str_contains($js, 'Drop inside'), 'free canvas drag/drop hooks still exist');
bp4g_check(str_contains($js, 'sbp-inline-field-updated') && str_contains($js, 'sbp-apply-preview-patch') && str_contains($apiPage, "'save_node'"), 'Builder-Pro-3J inline edit hooks still exist');
bp4g_check(is_file($basePath . '/docs/builder_pro_free_canvas_dragdrop.md'), 'Builder-Pro-4F docs still exist');
bp4g_check(is_file($basePath . '/app/license_api.php') && is_file($basePath . '/public/api/license/activate.php'), 'license API untouched');

if ($failures > 0) {
    echo "FAIL Builder-Pro-4G smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-4G smoke test completed.\n";
