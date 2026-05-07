<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "builder_pro4h_smoke_test.php is CLI-only.\n");
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/builder_pro_admin.php';

$basePath = dirname(__DIR__);
$failures = 0;

function bp4h_pass(string $message): void
{
    echo "PASS {$message}\n";
}

function bp4h_fail(string $message): void
{
    global $failures;
    $failures++;
    echo "FAIL {$message}\n";
}

function bp4h_check(bool $condition, string $message): void
{
    $condition ? bp4h_pass($message) : bp4h_fail($message);
}

function bp4h_first_by_type(array $element, string $type): ?array
{
    if (($element['type'] ?? '') === $type) {
        return $element;
    }
    foreach (($element['children'] ?? []) as $child) {
        if (is_array($child)) {
            $found = bp4h_first_by_type($child, $type);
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

bp4h_check(str_contains($builderPage, 'data-bp-image-controls'), 'media picker UI hooks exist');
bp4h_check(str_contains($builderPage, 'Choose from Media Library') && str_contains($builderPage, 'data-bp-open-media-picker'), 'Choose from Media Library button exists for image nodes');
bp4h_check(str_contains($builderPage, 'Upload Image') && str_contains($builderPage, 'data-bp-upload-trigger') && str_contains($builderPage, 'data-bp-upload-input'), 'Upload Image button exists for image nodes');
bp4h_check(str_contains($builderPage, 'Clear Image') && str_contains($builderPage, 'data-bp-clear-image'), 'Clear Image button exists');
bp4h_check(str_contains($builderPage, 'data-bp-media-picker') && str_contains($builderPage, 'data-bp-media-picker-grid'), 'media picker drawer/grid hooks exist');
bp4h_check(str_contains($apiPage, "'list_media'") && str_contains($apiPage, 'builder_pro_api_list_media'), 'list_media API action exists');
bp4h_check(str_contains($apiPage, "'upload_media'") && str_contains($apiPage, 'builder_pro_api_upload_media'), 'upload_media API action exists');
bp4h_check(str_contains($apiPage, 'csrf_token_is_valid') && str_contains($apiPage, 'admin_is_logged_in'), 'upload_media requires admin/CSRF through API guard');

$badExtensions = ['bad.svg', 'bad.php', 'bad.html', 'bad.js'];
foreach ($badExtensions as $name) {
    $errors = builder_pro_admin_upload_metadata_errors(['name' => $name, 'size' => 1024]);
    bp4h_check($errors !== [], 'upload_media rejects disallowed extension: ' . $name);
}

bp4h_check(builder_pro_validate_media_path('/uploads/pages/example.jpg'), 'media path validator accepts safe /uploads JPG path');
bp4h_check(builder_pro_validate_media_path('/uploads/pages/example.png'), 'media path validator accepts safe /uploads PNG path');
bp4h_check(!builder_pro_validate_media_path('/uploads/../secret.jpg'), 'media path validator rejects path traversal');
bp4h_check(!builder_pro_validate_media_path('javascript:alert(1).jpg'), 'media path validator rejects javascript media path');
bp4h_check(!builder_pro_validate_media_path('/uploads/pages/file.svg') && !builder_pro_validate_media_path('/uploads/pages/file.php'), 'media path validator rejects SVG/PHP paths');

$image = builder_pro_default_element('image');
$placeholderRender = builder_pro_render_page([
    'schema_version' => builder_pro_schema_version(),
    'page' => ['slug' => 'home', 'title' => 'Smoke', 'status' => 'draft'],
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
                'id' => 'section_smoke_image',
                'type' => 'section',
                'name' => 'Image Section',
                'settings' => ['content' => [], 'style' => [], 'advanced' => [], 'responsive' => []],
                'children' => [$image],
            ]],
        ]],
    ],
], ['builder_pro_preview' => true]);
bp4h_check(($placeholderRender['ok'] ?? false) && str_contains((string)$placeholderRender['html'], 'Image Placeholder'), 'image renderer shows placeholder when no image_path');
bp4h_check(!str_contains((string)$placeholderRender['html'], 'src=""'), 'image renderer does not output broken src');

$image['settings']['content']['image_path'] = '/uploads/pages/example.webp';
$image['settings']['content']['alt_text'] = 'Example asset';
$selectedRender = builder_pro_render_page([
    'schema_version' => builder_pro_schema_version(),
    'page' => ['slug' => 'home', 'title' => 'Smoke', 'status' => 'draft'],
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
                'id' => 'section_smoke_image',
                'type' => 'section',
                'name' => 'Image Section',
                'settings' => ['content' => [], 'style' => [], 'advanced' => [], 'responsive' => []],
                'children' => [$image],
            ]],
        ]],
    ],
], ['builder_pro_preview' => true]);
bp4h_check(($selectedRender['ok'] ?? false) && str_contains((string)$selectedRender['html'], 'src="/uploads/pages/example.webp"'), 'image renderer outputs selected image path safely');

bp4h_check(str_contains($js, 'applyMediaToSelected') && str_contains($js, 'data-bp-open-media-picker'), 'sidebar JS can apply selected media to node');
bp4h_check(str_contains($js, 'sbp-apply-preview-patch') && str_contains($js, 'replaceImageWithPlaceholder'), 'preview patch updates image node and clear placeholder');
bp4h_check(str_contains($js, "action', 'upload_media") && str_contains($js, 'FormData'), 'upload flow posts multipart media to upload_media');
bp4h_check(str_contains($js, 'clearSelectedImage') && str_contains($js, 'clearSelectedBackground'), 'clear image/background JS hooks exist');
bp4h_check(str_contains($css, '.sbp-media-picker') && str_contains($css, '.sbp-image-control') && str_contains($css, '.sbp-image-preview'), 'builder-pro.css contains media picker and image-control styles');

if (builder_pro_table_available()) {
    try {
        db()->beginTransaction();
        $page = builder_pro_seed_page_json('home');
        builder_pro_save_page('home', $page, 'draft');
        $section = bp4h_first_by_type($page['tree'], 'section');
        if ($section === null) {
            bp4h_fail('image persistence fixture section exists');
        } else {
            $add = builder_pro_admin_add_node('home', (string)$section['id'], 'image');
            $nodeId = (string)($add['node_id'] ?? '');
            $patch = json_encode([
                'settings' => [
                    'content' => [
                        'image_path' => '/uploads/pages/example.jpg',
                        'alt_text' => 'Smoke image',
                    ],
                ],
            ], JSON_UNESCAPED_SLASHES);
            $save = builder_pro_admin_save_node('home', $nodeId, $patch);
            $savedNode = is_array($save['node'] ?? null) ? $save['node'] : [];
            bp4h_check(($add['ok'] ?? false) && ($save['ok'] ?? false) && (($savedNode['settings']['content']['image_path'] ?? '') === '/uploads/pages/example.jpg'), 'save_node persists selected image path in rollback transaction');
        }
        db()->rollBack();
    } catch (Throwable) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        bp4h_fail('save_node rollback image path check completed');
    }
} else {
    bp4h_pass('save_node image persistence rollback skipped because builder_pages storage is unavailable');
}

bp4h_check(is_file($basePath . '/scripts/builder_pro4g_smoke_test.php'), 'Builder-Pro-4G smoke test remains present');
bp4h_check(is_file($basePath . '/scripts/builder_pro3j_smoke_test.php'), 'Builder-Pro-3J smoke test remains present');
bp4h_check(is_file($basePath . '/app/license_api.php') && is_file($basePath . '/public/api/license/activate.php'), 'license API untouched');

if ($failures > 0) {
    echo "FAIL Builder-Pro-4H smoke test completed with {$failures} failure(s).\n";
    exit(1);
}

echo "PASS Builder-Pro-4H smoke test completed.\n";
