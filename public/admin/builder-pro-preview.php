<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/builder_pro_admin.php';

require_admin_login();

$slug = builder_pro_normalize_slug((string)($_GET['page'] ?? 'home'));
$load = builder_pro_admin_load_page($slug);
$pageData = is_array($load['page'] ?? null) ? $load['page'] : builder_pro_page_for_slug($slug, builder_pro_load_sample_page());
$render = builder_pro_admin_render_preview($pageData);

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Robots-Tag: noindex, nofollow');
}

if (!($render['ok'] ?? false)) {
    $errors = $render['errors'] ?? ['Preview could not be rendered.'];
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Builder Pro Preview Error</title>
</head>
<body>
    <h1>Builder Pro preview unavailable</h1>
    <ul>
        <?php foreach ($errors as $error): ?>
            <li><?= e((string)$error) ?></li>
        <?php endforeach; ?>
    </ul>
</body>
</html>
    <?php
    exit;
}

echo builder_pro_admin_preview_document((string)$render['html'], (string)$render['css'], 'Builder Pro Preview');
