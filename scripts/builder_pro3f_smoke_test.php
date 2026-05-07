<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro3f_smoke_test.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_admin.php';

$basePath = dirname(__DIR__);
$failures = 0;

function bp3f_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp3f_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp3f_check(bool $condition, string $message): void
{
    $condition ? bp3f_pass($message) : bp3f_fail($message);
}

function bp3f_collect_by_type(array $element, string $type): array
{
    $found = [];
    if (($element['type'] ?? '') === $type) {
        $found[] = $element;
    }
    foreach (($element['children'] ?? []) as $child) {
        if (is_array($child)) {
            $found = array_merge($found, bp3f_collect_by_type($child, $type));
        }
    }

    return $found;
}

function bp3f_tree_contains_text(array $element, string $needle): bool
{
    $haystack = json_encode($element, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    return is_string($haystack) && str_contains($haystack, $needle);
}

$allowedTypes = builder_pro_allowed_element_types();
foreach (['global_header', 'header', 'logo', 'nav', 'nav_item', 'page_content', 'global_footer', 'footer', 'footer_column', 'footer_nav', 'social_link'] as $type) {
    bp3f_check(in_array($type, $allowedTypes, true), "allowed element types include {$type}");
}

$home = builder_pro_seed_page_json('home');
$product = builder_pro_seed_page_json('product');
$pricing = builder_pro_seed_page_json('pricing');
$docs = builder_pro_seed_page_json('docs');

foreach (builder_pro_known_page_slugs() as $slug) {
    $json = builder_pro_seed_page_json($slug);
    bp3f_check(builder_pro_validate_page_json($json) === [], "seeded JSON validates: {$slug}");
}

$topTypes = array_map(static fn (array $child): string => (string)($child['type'] ?? ''), $home['tree']['children'] ?? []);
bp3f_check(in_array('global_header', $topTypes, true), 'seed JSON for home includes global_header');
bp3f_check(in_array('page_content', $topTypes, true), 'seed JSON for home includes page_content');
bp3f_check(in_array('global_footer', $topTypes, true), 'seed JSON for home includes global_footer');
bp3f_check(json_encode($product) !== json_encode($home), 'seed JSON for product differs from home');
bp3f_check(bp3f_tree_contains_text($pricing['tree'], 'Pricing Matrix'), 'seed JSON for pricing includes pricing-related content');
bp3f_check(bp3f_tree_contains_text($docs['tree'], 'Docs Resource Grid') && bp3f_tree_contains_text($docs['tree'], 'Code Snippet Panel'), 'seed JSON for docs includes docs-related content');

$header = bp3f_collect_by_type($home['tree'], 'header')[0] ?? [];
$footer = bp3f_collect_by_type($home['tree'], 'footer')[0] ?? [];
bp3f_check(count(bp3f_collect_by_type($header, 'nav_item')) >= 6, 'header includes nav items');
bp3f_check(bp3f_tree_contains_text($footer, 'Copyright Text') || bp3f_tree_contains_text($footer, '(c) {{date.year}}'), 'footer includes copyright or footer links');

$render = builder_pro_render_page($home);
bp3f_check(($render['ok'] ?? false) === true, 'renderer supports site-frame page');
$html = (string)($render['html'] ?? '');
bp3f_check(str_contains($html, '<header') && str_contains($html, '<nav'), 'rendered output includes header/nav');
bp3f_check(str_contains($html, '<main'), 'rendered output includes page content');
bp3f_check(str_contains($html, '<footer'), 'rendered output includes footer');
bp3f_check(!str_contains(strtolower($html), '<script') && !str_contains(strtolower($html), 'javascript:'), 'rendered output remains script-safe');

bp3f_check(bp3f_tree_contains_text($home['tree'], 'Global Header'), 'tree/admin output contains Global Header label');
bp3f_check(bp3f_tree_contains_text($home['tree'], 'Page Content'), 'tree/admin output contains Page Content label');
bp3f_check(bp3f_tree_contains_text($home['tree'], 'Global Footer'), 'tree/admin output contains Global Footer label');

$loadDocs = builder_pro_load_page('docs');
bp3f_check(($loadDocs['page']['page']['slug'] ?? '') === 'docs', 'page switching still loads selected slug');

$seedScript = file_get_contents($basePath . '/scripts/builder_pro_seed_pages.php') ?: '';
bp3f_check(str_contains($seedScript, '--update'), 'seed script supports --update');
bp3f_check(str_contains($seedScript, '--force-frame'), 'seed script supports --force-frame');

bp3f_check(is_file($basePath . '/app/license_api.php'), 'license API file remains present');
bp3f_check(!is_file($basePath . '/public/admin/visual-builder.php'), 'old CMS-9 visual builder file is not restored');

if ($failures > 0) {
    echo "FAIL Builder-Pro-3F smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-3F smoke test completed.\n";
