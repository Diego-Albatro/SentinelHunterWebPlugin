<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/site_editor.php';

require_admin_login();

$slug = cms_normalize_page_slug((string)($_GET['page'] ?? 'home'));
if ($slug === '') {
    http_response_code(404);
    echo 'Preview page was not found.';
    exit;
}

$path = cms_public_page_path_for_slug($slug);
$file = dirname(__DIR__) . $path;
if (!is_file($file)) {
    http_response_code(404);
    echo 'Preview page was not found.';
    exit;
}

header_remove('X-Frame-Options');
header(
    "Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'; object-src 'none'; img-src 'self' data:; script-src 'self'; style-src 'self'; connect-src 'self'"
);

$_GET['cms_preview'] = '1';
$sectionKey = cms_normalize_key((string)($_GET['cms_section'] ?? ''), 120);
if ($sectionKey !== '') {
    $_GET['cms_section'] = $sectionKey;
} else {
    unset($_GET['cms_section']);
}

$query = ['cms_preview' => '1'];
if ($sectionKey !== '') {
    $query['cms_section'] = $sectionKey;
}

$_SERVER['SCRIPT_NAME'] = $path;
$_SERVER['PHP_SELF'] = $path;
$_SERVER['REQUEST_URI'] = $path . '?' . http_build_query($query);

require $file;
