<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/builder_pro_admin.php';

require_admin_login();

$slug = builder_pro_normalize_slug((string)($_GET['page'] ?? 'home'));
$token = (string)($_GET['token'] ?? '');
$asset = (string)($_GET['asset'] ?? '');
$preview = builder_pro_preview_payload($slug, $token);

builder_pro_preview_headers($asset === 'css' ? 'text/css; charset=UTF-8' : 'text/html; charset=UTF-8');

if ($asset === 'css') {
    echo $preview['css'];
    exit;
}

$cssQuery = $token !== '' ? ('token=' . rawurlencode($token)) : ('page=' . rawurlencode($slug));
$dynamicCssUrl = site_url('/admin/builder-pro-preview.php?' . $cssQuery . '&asset=css');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= e($preview['title']) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('/assets/css/builder-pro.css')) ?>">
    <link rel="stylesheet" href="<?= e($dynamicCssUrl) ?>">
    <script src="<?= e(asset_url('/assets/js/builder-pro.js')) ?>" defer></script>
</head>
<body class="sbp-preview-document" data-bp-preview-document>
    <?php if ($preview['errors'] !== []): ?>
        <main class="sbp-preview-error">
            <h1>Builder Pro preview unavailable</h1>
            <ul>
                <?php foreach ($preview['errors'] as $error): ?>
                    <li><?= e((string)$error) ?></li>
                <?php endforeach; ?>
            </ul>
        </main>
    <?php else: ?>
        <div class="sbp-rendered-preview"><?= $preview['html'] ?></div>
    <?php endif; ?>
</body>
</html>
<?php

function builder_pro_preview_headers(string $contentType): void
{
    if (headers_sent()) {
        return;
    }

    header('Content-Type: ' . $contentType);
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Frame-Options: SAMEORIGIN');
    header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'; object-src 'none'; img-src 'self' data:; script-src 'self'; style-src 'self'; connect-src 'self'");
}

function builder_pro_preview_payload(string $slug, string $token): array
{
    if ($token !== '') {
        $cached = builder_pro_admin_cached_preview($token);
        if ($cached !== null) {
            return [
                'title' => 'Builder Pro Preview',
                'html' => $cached['html'],
                'css' => $cached['css'],
                'errors' => [],
            ];
        }
    }

    $load = builder_pro_admin_load_page($slug);
    $pageData = is_array($load['page'] ?? null) ? $load['page'] : builder_pro_page_for_slug($slug, builder_pro_load_sample_page());
    $render = builder_pro_admin_render_preview($pageData);
    if (!($render['ok'] ?? false)) {
        return [
            'title' => 'Builder Pro Preview Error',
            'html' => '',
            'css' => '',
            'errors' => $render['errors'] ?? ['Preview could not be rendered.'],
        ];
    }

    return [
        'title' => 'Builder Pro Preview',
        'html' => (string)$render['html'],
        'css' => (string)$render['css'],
        'errors' => [],
    ];
}
