<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro3g_smoke_test.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_admin.php';
require_once __DIR__ . '/../app/builder_pro_cms_importer.php';

$basePath = dirname(__DIR__);
$failures = 0;

function bp3g_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp3g_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp3g_check(bool $condition, string $message): void
{
    $condition ? bp3g_pass($message) : bp3g_fail($message);
}

function bp3g_collect_by_type(array $element, string $type): array
{
    $found = [];
    if (($element['type'] ?? '') === $type) {
        $found[] = $element;
    }
    foreach (($element['children'] ?? []) as $child) {
        if (is_array($child)) {
            $found = array_merge($found, bp3g_collect_by_type($child, $type));
        }
    }

    return $found;
}

bp3g_check(function_exists('builder_pro_import_known_cms_pages'), 'importer file loads');

$slugs = builder_pro_cms_import_supported_slugs();
foreach (['home', 'product', 'pricing', 'docs', 'contact'] as $slug) {
    bp3g_check(in_array($slug, $slugs, true), "supported slugs include {$slug}");
}

$homePage = builder_pro_cms_page_row('home');
bp3g_check(is_array($homePage), 'CMS page lookup works for home if CMS seeded');

if (is_array($homePage)) {
    $homeSections = builder_pro_cms_sections_for_page((int)$homePage['id']);
    $generated = builder_pro_cms_page_to_builder_json($homePage, $homeSections, builder_pro_cms_theme_settings());
    $topTypes = array_map(static fn (array $child): string => (string)($child['type'] ?? ''), $generated['tree']['children'] ?? []);
    bp3g_check(in_array('global_header', $topTypes, true), 'generated JSON includes global_header');
    bp3g_check(in_array('page_content', $topTypes, true), 'generated JSON includes page_content');
    bp3g_check(in_array('global_footer', $topTypes, true), 'generated JSON includes global_footer');
    bp3g_check(builder_pro_validate_page_json($generated) === [], 'generated JSON validates');
    bp3g_check((string)($generated['globals']['source']['type'] ?? '') === 'cms_import', 'generated JSON has imported CMS source marker');

    $sections = bp3g_collect_by_type($generated['tree'], 'section');
    $firstSection = $sections[0] ?? [];
    bp3g_check((string)($firstSection['settings']['advanced']['source_section_type'] ?? '') !== '', 'imported section preserves source section type metadata');
    bp3g_check((string)($firstSection['settings']['advanced']['source_section_key'] ?? '') !== '', 'imported section preserves source section key metadata');

    $render = builder_pro_render_page($generated, builder_pro_admin_context($generated));
    bp3g_check(($render['ok'] ?? false) === true && str_contains((string)($render['html'] ?? ''), '<header'), 'Builder-Pro preview can render generated JSON');

    if (builder_pro_table_available()) {
        try {
            db()->beginTransaction();
            $save = builder_pro_save_page('home', $generated, 'draft');
            bp3g_check(($save['ok'] ?? false) && ($save['saved'] ?? false), 'builder_pages save path validates before save');
            db()->rollBack();
        } catch (Throwable) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            bp3g_fail('builder_pages save path validates before save');
        }
    } else {
        bp3g_pass('builder_pages save path skipped because table is unavailable');
    }
}

$unsupported = builder_pro_cms_section_to_element([
    'id' => 999999,
    'page_slug' => 'home',
    'section_key' => 'unsupported_demo',
    'section_type' => 'strange_block',
    'title' => 'Unsupported Demo',
    'subtitle' => 'Unsupported content imports safely.',
    'content_json' => json_encode(['custom' => ['title' => 'Raw CMS data']], JSON_THROW_ON_ERROR),
]);
bp3g_check(($unsupported['type'] ?? '') === 'section', 'unsupported section maps to generic safe section');
bp3g_check((string)($unsupported['settings']['advanced']['source_section_type'] ?? '') === 'strange_block', 'unsupported section preserves raw source type metadata');
bp3g_check(builder_pro_validate_element($unsupported) === [], 'unsupported generic section validates');

$script = file_get_contents($basePath . '/scripts/builder_pro_import_cms_pages.php') ?: '';
bp3g_check(is_file($basePath . '/scripts/builder_pro_import_cms_pages.php'), 'import script exists');
bp3g_check(str_contains($script, '--dry-run'), 'import script supports --dry-run marker/logic');
bp3g_check(str_contains($script, '--update'), 'import script supports --update marker/logic');

$builderPage = file_get_contents($basePath . '/public/admin/builder-pro.php') ?: '';
$apiPage = file_get_contents($basePath . '/public/admin/builder-pro-api.php') ?: '';
bp3g_check(str_contains($builderPage, 'data-bp-source-label'), 'builder UI exposes source label state');
bp3g_check(str_contains($apiPage, 'source_label'), 'API returns source label state');
bp3g_check(is_file($basePath . '/app/license_api.php'), 'license API file remains present');
bp3g_check(!is_file($basePath . '/public/admin/visual-builder.php'), 'old CMS-9 visual builder file is not restored');

if ($failures > 0) {
    echo "FAIL Builder-Pro-3G smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-3G smoke test completed.\n";
