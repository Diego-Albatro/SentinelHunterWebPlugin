<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro3h_smoke_test.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_admin.php';
require_once __DIR__ . '/../app/builder_pro_cms_importer.php';
require_once __DIR__ . '/../app/builder_pro_components.php';
require_once __DIR__ . '/../app/builder_pro_preview_css.php';

$basePath = dirname(__DIR__);
$failures = 0;

function bp3h_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp3h_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp3h_check(bool $condition, string $message): void
{
    $condition ? bp3h_pass($message) : bp3h_fail($message);
}

function bp3h_component_section(array $content): array
{
    return [
        'id' => 'section_component_test',
        'type' => 'section',
        'name' => 'Component Test',
        'settings' => ['content' => [], 'style' => [], 'advanced' => [], 'responsive' => []],
        'children' => [
            [
                'id' => 'component_test',
                'type' => 'repeater',
                'name' => 'Component',
                'settings' => ['content' => $content, 'style' => [], 'advanced' => [], 'responsive' => []],
                'children' => [],
            ],
        ],
    ];
}

function bp3h_sample_with_section(array $section): array
{
    $page = builder_pro_seed_page_json('home');
    foreach ($page['tree']['children'] as $index => $child) {
        if (is_array($child) && ($child['type'] ?? '') === 'page_content') {
            $page['tree']['children'][$index]['children'][] = $section;
            break;
        }
    }

    return $page;
}

bp3h_check(function_exists('builder_pro_render_feature_grid_component'), 'builder_pro_components.php loads');
bp3h_check(function_exists('builder_pro_preview_css'), 'builder_pro_preview_css.php loads');

$rendererSource = file_get_contents($basePath . '/app/builder_pro_renderer.php') ?: '';
$previewCss = builder_pro_preview_css();
$builderCss = file_get_contents($basePath . '/public/assets/css/builder-pro.css') ?: '';
$builderJs = file_get_contents($basePath . '/public/assets/js/builder-pro.js') ?: '';

bp3h_check(str_contains($rendererSource, 'builder_pro_components.php') && str_contains($rendererSource, 'builder_pro_render_component_by_type'), 'renderer includes/uses component helpers');
bp3h_check(str_contains($previewCss, '.sbp-rendered-page'), 'preview CSS includes .sbp-rendered-page');
bp3h_check(str_contains($previewCss, '.sbp-rendered-page .sbp-type-header') && str_contains($previewCss, '.sbp-primary-nav'), 'preview CSS includes header/nav flex rules');
bp3h_check(str_contains($previewCss, '.sbp-editor-preview') && str_contains($previewCss, '.sbp-selected'), 'preview CSS includes editor-only hover/selected rules');
bp3h_check(str_contains($previewCss, '.sbp-device-frame') && str_contains($builderCss, '.sbp-admin-shell[data-device="mobile"] .sbp-device-frame'), 'preview CSS includes device frame/parity rules');

$featureHtml = builder_pro_render_feature_grid_component([
    ['title' => 'API Signals', 'body' => 'Endpoint, parameter, and response clues.', 'severity' => 'High'],
]);
bp3h_check(str_contains($featureHtml, 'sbp-component-card') && str_contains($featureHtml, 'API Signals'), 'feature/signal data renders as cards');

$pricingHtml = builder_pro_render_pricing_component([
    ['name' => 'Pilot', 'price' => 'Manual', 'features' => ['Scope review', 'Report']],
]);
bp3h_check(str_contains($pricingHtml, 'sbp-price-card') && str_contains($pricingHtml, '<li>Scope review</li>'), 'pricing data renders as pricing cards');

$faqHtml = builder_pro_render_faq_component([
    ['question' => 'Authorized only?', 'answer' => 'Yes.'],
]);
bp3h_check(str_contains($faqHtml, '<details') && str_contains($faqHtml, 'Authorized only?'), 'FAQ data renders as FAQ list/accordion-safe output');

$codeHtml = builder_pro_render_code_snippet_component(['language' => 'html', 'code' => '<script>alert(1)</script>']);
bp3h_check(str_contains($codeHtml, '&lt;') && !str_contains(strtolower($codeHtml), '<script'), 'code snippet renders escaped code');

$placeholderHtml = builder_pro_render_visual_placeholder('radar', 'Radar preview');
bp3h_check(str_contains($placeholderHtml, 'sbp-visual-placeholder') && str_contains($placeholderHtml, 'sbp-radar-ring'), 'missing radar/visual renders placeholder');

$sectionPage = bp3h_sample_with_section(bp3h_component_section([
    'component_type' => 'feature_grid',
    'items' => [
        ['title' => 'Signal A', 'body' => 'Rendered from structured content.'],
    ],
]));
$sectionRender = builder_pro_render_page($sectionPage);
bp3h_check(($sectionRender['ok'] ?? false) === true && str_contains((string)$sectionRender['html'], 'sbp-feature-grid'), 'repeater component renders through renderer');

$homePage = builder_pro_cms_page_row('home');
if (is_array($homePage)) {
    $generated = builder_pro_cms_page_to_builder_json($homePage, builder_pro_cms_sections_for_page((int)$homePage['id']), builder_pro_cms_theme_settings());
    $render = builder_pro_render_page($generated, builder_pro_admin_context($generated));
    $html = (string)($render['html'] ?? '');
    $css = (string)($render['css'] ?? '');
    bp3h_check(($render['ok'] ?? false) === true, 'Builder-Pro preview can render CMS-derived JSON');
    bp3h_check(str_contains($html, 'sbp-rendered-page') && str_contains($css, '.sbp-rendered-page'), 'renderer output includes scoped preview wrapper and CSS');
    bp3h_check(str_contains($html, 'sbp-site-header') && str_contains($html, 'sbp-primary-nav'), 'header renderer includes nav and CTA alignment classes');
    bp3h_check(str_contains($html, 'sbp-visual-placeholder') || str_contains($html, 'sbp-component-card') || str_contains($html, 'sbp-price-card'), 'CMS-derived content renders components/placeholders');
    bp3h_check(!preg_match('/\{\s*"?(signals|features|cards)"?\s*:/i', $html), 'renderer output does not contain raw "{ signals" style text');
    bp3h_check(!str_contains(strtolower($html . $css), 'javascript:'), 'renderer output does not contain unescaped javascript:');
    bp3h_check(!str_contains(strtolower($html . $css), '<script'), 'renderer output does not contain raw <script>');
} else {
    bp3h_pass('CMS-derived render checks skipped because home CMS page is unavailable');
}

bp3h_check(str_contains($builderJs, 'data-bp-device') && str_contains($builderJs, 'shell.dataset.device'), 'device mode JS hooks exist');
bp3h_check(str_contains($builderJs, 'data-bp-refresh') && str_contains($builderJs, 'refreshPreview'), 'refresh preview JS hook exists');
bp3h_check(is_file($basePath . '/app/license_api.php'), 'license API file remains present');
bp3h_check(!is_file($basePath . '/public/admin/visual-builder.php'), 'old CMS-9 visual builder file is not restored');

if ($failures > 0) {
    echo "FAIL Builder-Pro-3H smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-3H smoke test completed.\n";
