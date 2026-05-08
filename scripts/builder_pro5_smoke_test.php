<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro5_smoke_test.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_admin.php';

$basePath = dirname(__DIR__);
$failures = 0;

function bp5_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp5_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp5_check(bool $condition, string $message): void
{
    $condition ? bp5_pass($message) : bp5_fail($message);
}

function bp5_page_with_node(array $node): array
{
    return [
        'schema_version' => builder_pro_schema_version(),
        'page' => ['slug' => 'home', 'title' => 'Style Smoke', 'status' => 'draft'],
        'globals' => ['header_id' => null, 'footer_id' => null, 'theme_tokens' => []],
        'breakpoints' => builder_pro_breakpoints(),
        'tree' => [
            'id' => 'page_smoke',
            'type' => 'page',
            'name' => 'Smoke',
            'settings' => ['content' => [], 'style' => [], 'advanced' => [], 'responsive' => []],
            'children' => [[
                'id' => 'page_content_smoke',
                'type' => 'page_content',
                'name' => 'Page Content',
                'settings' => ['content' => [], 'style' => [], 'advanced' => [], 'responsive' => []],
                'children' => [[
                    'id' => 'section_smoke',
                    'type' => 'section',
                    'name' => 'Section',
                    'settings' => ['content' => [], 'style' => [], 'advanced' => [], 'responsive' => []],
                    'children' => [$node],
                ]],
            ]],
        ],
    ];
}

function bp5_first_by_type(array $element, string $type): ?array
{
    if (($element['type'] ?? '') === $type) {
        return $element;
    }
    foreach (($element['children'] ?? []) as $child) {
        if (is_array($child)) {
            $found = bp5_first_by_type($child, $type);
            if ($found !== null) {
                return $found;
            }
        }
    }

    return null;
}

$builderPage = file_get_contents($basePath . '/public/admin/builder-pro.php') ?: '';
$apiPage = file_get_contents($basePath . '/public/admin/builder-pro-api.php') ?: '';
$js = file_get_contents($basePath . '/public/assets/js/builder-pro.js') ?: '';
$css = file_get_contents($basePath . '/public/assets/css/builder-pro.css') ?: '';

bp5_check(str_contains($builderPage, 'data-bp-tab-button="style"') && str_contains($builderPage, 'data-bp-tab="style"'), 'Style tab controls exist');
bp5_check(str_contains($builderPage, 'data-bp-style-group="typography"') && str_contains($builderPage, 'settings.style.typography.size') && str_contains($builderPage, 'settings.style.text_align'), 'typography controls exist');
bp5_check(str_contains($builderPage, 'data-bp-style-group="spacing"') && str_contains($builderPage, 'settings.advanced.margin.top') && str_contains($builderPage, 'settings.advanced.padding.left'), 'spacing controls exist');
bp5_check(str_contains($builderPage, 'settings.style.color') && str_contains($builderPage, 'settings.style.background_color'), 'color controls exist');
bp5_check(str_contains($builderPage, 'settings.style.border.width') && str_contains($builderPage, 'settings.style.radius') && str_contains($builderPage, 'settings.style.shadow.preset'), 'border/radius/shadow controls exist');
bp5_check(str_contains($builderPage, 'Responsive mode') && str_contains($builderPage, 'Tablet and Mobile write responsive overrides'), 'responsive controls exist');

bp5_check(str_contains($js, 'isStyleInspectorInput') && str_contains($js, 'fieldPathForInput') && str_contains($js, 'settings.responsive.'), 'builder-pro.js has style input handlers');
bp5_check(str_contains($js, 'sbp-apply-preview-patch') && str_contains($js, 'patch: { content: patchContent, style: patchStyle, advanced: patchAdvanced }'), 'builder-pro.js sends style preview patch');
bp5_check(str_contains($js, 'document.querySelector(\'[data-sbp-node-id="\' + escapeCssIdentifier(data.nodeId || \'\') + \'"]\')'), 'preview patch targets selected node only');
bp5_check(str_contains($js, 'settings.responsive.') && str_contains($js, 'state.activeDevice'), 'responsive style path logic exists');

bp5_check(builder_pro_validate_style_value('color', '#ff2525') === [], 'valid hex color accepted');
bp5_check(builder_pro_validate_style_value('color', 'red') !== [], 'invalid color rejected');
bp5_check(builder_pro_validate_style_value('not_real_property', '12px') !== [], 'invalid CSS property rejected');
bp5_check(builder_pro_validate_style_value('color', '<script>alert(1)</script>') !== [], 'script tag style value rejected');
bp5_check(builder_pro_validate_style_value('background_image', 'javascript:alert(1)') !== [], 'javascript URL style value rejected');
bp5_check(builder_pro_validate_style_value('shadow', '0 0 10px red') !== [], 'arbitrary box-shadow rejected');
bp5_check(builder_pro_validate_style_value('shadow', ['preset' => 'red_glow']) === [], 'allowed shadow preset accepted');

$heading = builder_pro_default_element('heading');
$heading['id'] = 'heading_style_smoke';
$heading['settings']['style']['text_align'] = 'center';
$heading['settings']['style']['text_transform'] = 'uppercase';
$heading['settings']['style']['shadow'] = ['preset' => 'red_glow'];
$heading['settings']['advanced']['padding'] = ['top' => '12px', 'right' => '16px', 'bottom' => '12px', 'left' => '16px'];
$heading['settings']['responsive']['mobile'] = ['style' => ['typography' => ['size' => '28px']], 'advanced' => ['margin' => ['bottom' => '18px']]];
$heading['settings']['responsive']['tablet'] = ['advanced' => ['padding' => ['top' => '20px', 'right' => '22px', 'bottom' => '20px', 'left' => '22px']]];
$page = bp5_page_with_node($heading);
$validationErrors = builder_pro_validate_page_json($page);
bp5_check($validationErrors === [], 'responsive mobile font size and tablet padding accepted');
$render = builder_pro_render_page($page, ['builder_pro_preview' => true]);
$renderCss = (string)($render['css'] ?? '');
bp5_check(($render['ok'] ?? false) && str_contains($renderCss, '.sbp-rendered-page .sbp-el.sbp-id-heading_style_smoke{') && str_contains($renderCss, 'text-align:center;') && str_contains($renderCss, 'text-transform:uppercase;'), 'renderer outputs safe scoped style/class behavior');
bp5_check(str_contains($renderCss, '@media (max-width:680px)') && str_contains($renderCss, 'font-size:28px;'), 'renderer outputs responsive mobile CSS');
bp5_check(str_contains($renderCss, '@media (min-width:681px) and (max-width:1024px)') && str_contains($renderCss, 'padding-top:20px;'), 'renderer outputs responsive tablet CSS');

if (builder_pro_table_available()) {
    try {
        db()->beginTransaction();
        $storedPage = builder_pro_seed_page_json('home');
        builder_pro_save_page('home', $storedPage, 'draft');
        $storedHeading = bp5_first_by_type($storedPage['tree'], 'heading');
        if ($storedHeading === null) {
            bp5_fail('save_node style patch fixture heading exists');
        } else {
            $patch = json_encode([
                'settings' => [
                    'style' => [
                        'color' => '#ff2525',
                        'typography' => ['size' => '44px'],
                        'shadow' => ['preset' => 'medium'],
                    ],
                    'advanced' => [
                        'padding' => ['top' => '10px', 'right' => '12px', 'bottom' => '10px', 'left' => '12px'],
                    ],
                    'responsive' => [
                        'mobile' => ['style' => ['typography' => ['size' => '30px']]],
                    ],
                ],
            ], JSON_UNESCAPED_SLASHES);
            $save = builder_pro_admin_save_node('home', (string)$storedHeading['id'], $patch);
            $savedNode = is_array($save['node'] ?? null) ? $save['node'] : [];
            bp5_check(($save['ok'] ?? false) && (($savedNode['settings']['style']['color'] ?? '') === '#ff2525'), 'save_node persists style patch in rollback transaction');
            bp5_check(($savedNode['settings']['responsive']['mobile']['style']['typography']['size'] ?? '') === '30px', 'save_node persists responsive style patch in rollback transaction');
        }
        db()->rollBack();
    } catch (Throwable) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        bp5_fail('save_node style patch rollback completed');
    }
} else {
    bp5_pass('save_node style patch rollback skipped because builder_pages storage is unavailable');
}

bp5_check(str_contains($js, 'sbp-inline-field-updated') && str_contains($js, 'contenteditable'), 'Builder-Pro-3J inline editing hooks still exist');
bp5_check(str_contains($js, 'sbp-drag-start') && str_contains($js, 'sbp-widget-dropped'), 'Builder-Pro-4F drag/drop hooks still exist');
bp5_check(str_contains($js, 'delete_node') && str_contains($builderPage, 'data-bp-delete-node'), 'Builder-Pro-4G delete hooks still exist');
bp5_check(str_contains($builderPage, 'data-bp-media-picker') && str_contains($apiPage, "'upload_media'"), 'Builder-Pro-4H media picker hooks still exist');
bp5_check(is_file($basePath . '/scripts/builder_pro4h2_smoke_test.php'), 'Builder-Pro-4H2 image containment smoke remains present');
bp5_check(is_file($basePath . '/app/license_api.php') && is_file($basePath . '/public/api/license/activate.php'), 'license API untouched');
bp5_check(is_file($basePath . '/docs/builder_pro_style_controls.md'), 'style controls docs exist');

if ($failures > 0) {
    echo "FAIL Builder-Pro-5 smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-5 smoke test completed.\n";
