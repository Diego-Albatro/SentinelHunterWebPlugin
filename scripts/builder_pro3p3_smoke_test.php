<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro3p3_smoke_test.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_admin.php';

$basePath = dirname(__DIR__);
$failures = 0;

function bp3p3_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp3p3_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp3p3_check(bool $condition, string $message): void
{
    $condition ? bp3p3_pass($message) : bp3p3_fail($message);
}

function bp3p3_first_content_text_by_type(array $element, string $type): string
{
    if (($element['type'] ?? '') === $type) {
        return (string)($element['settings']['content']['text'] ?? '');
    }
    foreach (($element['children'] ?? []) as $child) {
        if (!is_array($child)) {
            continue;
        }
        $found = bp3p3_first_content_text_by_type($child, $type);
        if ($found !== '') {
            return $found;
        }
    }

    return '';
}

bp3p3_check(is_bool(builder_pro_table_available()), 'builder_pages table availability helper works');

$known = builder_pro_known_page_slugs();
foreach (['home', 'product', 'pricing', 'docs', 'contact'] as $slug) {
    bp3p3_check(in_array($slug, $known, true), "known page slugs include {$slug}");
}

$headings = [];
foreach ($known as $slug) {
    $json = builder_pro_seed_page_json($slug);
    $errors = builder_pro_validate_page_json($json);
    bp3p3_check($errors === [], "seed page JSON validates: {$slug}");
    bp3p3_check(($json['page']['slug'] ?? '') === $slug, "seed page JSON has matching page.slug: {$slug}");
    $heading = bp3p3_first_content_text_by_type($json['tree'], 'heading');
    $headings[$slug] = $heading;
    bp3p3_check(str_contains((string)($json['page']['title'] ?? ''), builder_pro_page_title($slug)) && $heading !== '', "seed page JSON has page-specific title/content: {$slug}");
}
bp3p3_check(count(array_unique($headings)) === count($headings), 'seed page headings are unique per slug');

$seedScript = $basePath . '/scripts/builder_pro_seed_pages.php';
bp3p3_check(is_file($seedScript), 'seed script exists');
$seedSource = file_get_contents($seedScript) ?: '';
bp3p3_check(str_contains($seedSource, '!$update') && str_contains($seedSource, '$preserved++'), 'seed script preserves existing rows by default');
bp3p3_check(str_contains($seedSource, '--update'), 'seed script supports --update mode');

if (builder_pro_table_available()) {
    try {
        db()->beginTransaction();
        foreach (['product', 'pricing'] as $slug) {
            $seed = builder_pro_seed_page_json($slug);
            $payload = json_encode($seed, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $stmt = db()->prepare(
                'INSERT INTO builder_pages (page_slug, builder_json, status, created_at, updated_at)
                 VALUES (:slug, :json, :status, UTC_TIMESTAMP(), UTC_TIMESTAMP())
                 ON DUPLICATE KEY UPDATE builder_json = VALUES(builder_json), status = VALUES(status), updated_at = UTC_TIMESTAMP()'
            );
            $stmt->execute([':slug' => $slug, ':json' => $payload, ':status' => 'draft']);
        }

        $productLoad = builder_pro_load_page('product');
        bp3p3_check(($productLoad['page']['page']['slug'] ?? '') === 'product', 'storage load_page returns selected slug when row exists');
        bp3p3_check(($productLoad['storage_state'] ?? '') === 'storage_ready', 'storage load_page reports storage ready for existing row');

        $save = builder_pro_save_page('pricing', builder_pro_seed_page_json('pricing'), 'draft');
        bp3p3_check(($save['ok'] ?? false) && ($save['saved'] ?? false), 'save_page saves selected slug in rollback transaction');
        $pricingLoad = builder_pro_load_page('pricing');
        bp3p3_check(($pricingLoad['page']['page']['slug'] ?? '') === 'pricing', 'saved page reloads selected slug in rollback transaction');

        db()->rollBack();
    } catch (Throwable) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        bp3p3_fail('storage rollback transaction checks completed');
    }
} else {
    $missing = builder_pro_load_page('product');
    bp3p3_check(($missing['storage_state'] ?? '') === 'sample_mode', 'storage clearly reports sample mode when builder_pages table is missing');
}

$builderPage = file_get_contents($basePath . '/public/admin/builder-pro.php') ?: '';
$apiPage = file_get_contents($basePath . '/public/admin/builder-pro-api.php') ?: '';
$previewPage = file_get_contents($basePath . '/public/admin/builder-pro-preview.php') ?: '';
$js = file_get_contents($basePath . '/public/assets/js/builder-pro.js') ?: '';

bp3p3_check(str_contains($js, "window.location.href = '?page='"), 'page selector has change/reload logic');
bp3p3_check(str_contains($apiPage, 'builder_pro_api_load_page($slug)'), 'builder-pro-api load_page accepts slug');
bp3p3_check(str_contains($previewPage, 'builder_pro_admin_load_page($slug)'), 'builder-pro-preview references selected slug');
bp3p3_check(str_contains($builderPage, 'Storage Ready'), 'Storage Ready state is present');
bp3p3_check(str_contains($builderPage, 'Missing Page Record'), 'Missing Page Record state is present');
bp3p3_check(str_contains($builderPage, 'Sample Mode'), 'Sample Mode text is specific and not misleading');

bp3p3_check(is_file($basePath . '/app/license_api.php'), 'license API file remains present');
bp3p3_check(!is_file($basePath . '/public/admin/visual-builder.php'), 'old CMS-9 visual builder file is not restored');

if ($failures > 0) {
    echo "FAIL Builder-Pro-3P3 smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-3P3 smoke test completed.\n";
