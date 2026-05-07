<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro4r_smoke_test.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_admin.php';

$basePath = dirname(__DIR__);
$failures = 0;

function bp4r_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp4r_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp4r_check(bool $condition, string $message): void
{
    $condition ? bp4r_pass($message) : bp4r_fail($message);
}

$builderPage = file_get_contents($basePath . '/public/admin/builder-pro.php') ?: '';
$apiPage = file_get_contents($basePath . '/public/admin/builder-pro-api.php') ?: '';
$js = file_get_contents($basePath . '/public/assets/js/builder-pro.js') ?: '';
$css = file_get_contents($basePath . '/public/assets/css/builder-pro.css') ?: '';
$previewCss = file_get_contents($basePath . '/app/builder_pro_preview_css.php') ?: '';

bp4r_check(str_contains($builderPage, 'data-bp-tab-button="media"') && str_contains($builderPage, 'data-bp-media-list'), 'Media tab hooks exist');
bp4r_check(function_exists('builder_pro_admin_list_media_assets') && str_contains($apiPage, "'list_media'"), 'media listing API/helper exists');
bp4r_check(str_contains($builderPage, 'data-bp-set-media-image') || str_contains($js, 'data-bp-set-media-image'), 'Set as image hook exists');
bp4r_check(str_contains($builderPage, 'data-bp-set-media-background') || str_contains($js, 'data-bp-set-media-background'), 'Set as background hook exists');
foreach (['settings.style.width', 'settings.style.max_width', 'settings.style.height', 'settings.style.object_fit'] as $field) {
    bp4r_check(str_contains($builderPage, $field), 'image style field exists: ' . $field);
}
foreach (['settings.style.background_image', 'settings.style.background_size', 'settings.style.background_position', 'settings.style.background_repeat'] as $field) {
    bp4r_check(str_contains($builderPage, $field), 'background style field exists: ' . $field);
}
bp4r_check(builder_pro_validate_media_path('/uploads/builder-pro-test.webp'), 'image_path validation accepts safe upload path');
bp4r_check(builder_pro_validate_style_value('background_image', '/uploads/builder-pro-test.webp') === [], 'background_image validation accepts safe upload path');
bp4r_check(builder_pro_validate_style_value('object_fit', 'cover') === [], 'object_fit validation accepts allowlisted value');
bp4r_check(builder_pro_validate_style_value('background_size', 'cover') === [], 'background_size validation accepts cover');
bp4r_check(builder_pro_validate_style_value('background_position', 'center center') === [], 'background_position validation accepts safe value');
bp4r_check(builder_pro_validate_style_value('background_repeat', 'no-repeat') === [], 'background_repeat validation accepts allowlisted value');
bp4r_check(builder_pro_validate_style_value('background_image', 'javascript:alert(1)') !== [], 'unsafe javascript image path is rejected');
bp4r_check(builder_pro_validate_style_value('object_fit', 'expression(alert(1))') !== [], 'unsafe CSS value is rejected');

$page = builder_pro_default_page_schema();
$page['page'] = ['slug' => 'home', 'title' => 'Smoke', 'status' => 'draft'];
$image = builder_pro_default_element('image');
$image['id'] = 'bp4r_image';
$image['settings']['content']['image_path'] = '/uploads/builder-pro-test.webp';
$image['settings']['content']['alt_text'] = 'Builder Pro test image';
$image['settings']['style'] = [
    'width' => '320px',
    'max_width' => '100%',
    'height' => 'auto',
    'object_fit' => 'contain',
    'border_radius' => '18px',
];
$section = builder_pro_default_element('section');
$section['id'] = 'bp4r_section';
$section['settings']['style'] = [
    'background_image' => '/uploads/builder-pro-test.webp',
    'background_size' => 'cover',
    'background_position' => 'center center',
    'background_repeat' => 'no-repeat',
    'background_color' => '#050505',
];
$section['children'] = [$image];
$content = builder_pro_default_element('page_content');
$content['id'] = 'bp4r_content';
$content['children'] = [$section];
$page['tree']['children'] = [$content];

$errors = builder_pro_validate_page_json($page);
bp4r_check($errors === [], 'image/background smoke JSON validates');
$render = builder_pro_render_page($page, ['builder_pro_preview' => true]);
$html = (string)($render['html'] ?? '');
$renderedCss = (string)($render['css'] ?? '');
bp4r_check(($render['ok'] ?? false) && str_contains($html, 'src="/uploads/builder-pro-test.webp"'), 'image renderer outputs safe img src');
bp4r_check(str_contains($renderedCss, 'background-image:url(&quot;/uploads/builder-pro-test.webp&quot;);') || str_contains($renderedCss, 'background-image:url("/uploads/builder-pro-test.webp");'), 'background renderer outputs safe background-image only for safe paths');
bp4r_check(str_contains($renderedCss, 'object-fit:contain;') && str_contains($renderedCss, 'max-width:100%;'), 'image sizing CSS renders');

$knownStructured = [
    'cards' => [
        ['title' => 'Signal mapping', 'body' => 'Mapped as a card instead of raw JSON.'],
    ],
];
$component = builder_pro_render_component_by_type('cards', $knownStructured, []);
bp4r_check(str_contains($component, 'Signal mapping') && !str_contains($component, 'Structured CMS data preserved'), 'known card content does not render huge generic placeholder');
$placeholder = builder_pro_render_visual_placeholder('media_panel', 'Structured CMS data preserved for this section');
bp4r_check(!str_contains($placeholder, 'Structured CMS data preserved') && str_contains($placeholder, 'CMS structured content'), 'unknown structured placeholder is reduced and relabeled');
bp4r_check(str_contains($previewCss, 'Canvas drag/drop is limited; use Add to Selected or Navigator'), 'canvas limitation label exists');

bp4r_check(str_contains($builderPage, 'data-bp-selected-drop-zone') && str_contains($js, 'addWidgetToParent'), 'add-to-selected fallback still exists');
bp4r_check(str_contains($apiPage, "'add_node'"), 'add_node still exists');
bp4r_check(str_contains($apiPage, "'move_node'"), 'move_node still exists');
bp4r_check(str_contains($js, 'sbp-inline-field-updated') && str_contains($js, 'sbp-apply-preview-patch'), 'Builder-Pro-3J inline edit hooks still exist');
bp4r_check(str_contains($js, 'applyMediaToSelected') && str_contains($js, 'background_image'), 'media live preview hooks exist');
bp4r_check(is_file($basePath . '/docs/builder_pro_media_controls.md'), 'media controls docs exist');
bp4r_check(is_file($basePath . '/docs/builder_pro4_repair.md'), 'Builder-Pro-4R repair docs exist');
bp4r_check(is_file($basePath . '/app/license_api.php'), 'license API file remains present');
bp4r_check(!is_file($basePath . '/public/admin/visual-builder.php'), 'old CMS-9 visual builder file is not restored');

if ($failures > 0) {
    echo "FAIL Builder-Pro-4R smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-4R smoke test completed.\n";
