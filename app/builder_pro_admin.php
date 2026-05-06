<?php
declare(strict_types=1);

require_once __DIR__ . '/builder_pro_storage.php';
require_once __DIR__ . '/builder_pro_renderer.php';

function builder_pro_admin_page_slugs(): array
{
    return [
        'home' => 'Home',
        'product' => 'Product',
        'pricing' => 'Pricing',
        'pilot_review' => 'Pilot Review',
        'docs' => 'Docs',
        'contact' => 'Contact',
        'login' => 'Login',
        'register' => 'Register',
        'dashboard' => 'Dashboard',
    ];
}

function builder_pro_admin_context(array $page): array
{
    $admin = function_exists('current_admin') ? current_admin() : null;
    $pageMeta = is_array($page['page'] ?? null) ? $page['page'] : [];

    return [
        'site' => [
            'name' => 'SentinelHunter',
            'tagline' => 'Security scanner',
        ],
        'page' => [
            'title' => (string)($pageMeta['title'] ?? ''),
            'slug' => (string)($pageMeta['slug'] ?? ''),
        ],
        'user' => [
            'email' => is_array($admin) ? (string)($admin['email'] ?? '') : '',
        ],
        'license' => [
            'plan' => '',
        ],
    ];
}

function builder_pro_admin_load_page(string $slug): array
{
    return builder_pro_load_page($slug);
}

function builder_pro_admin_validate_json(mixed $json): array
{
    $decoded = builder_pro_decode_json($json);
    if (!$decoded['ok']) {
        return ['ok' => false, 'data' => null, 'errors' => $decoded['errors']];
    }

    $errors = builder_pro_validate_page_json($decoded['data']);

    return ['ok' => $errors === [], 'data' => $decoded['data'], 'errors' => $errors];
}

function builder_pro_admin_render_preview(mixed $json): array
{
    $validation = builder_pro_admin_validate_json($json);
    if (!$validation['ok']) {
        return ['ok' => false, 'html' => '', 'css' => '', 'errors' => $validation['errors'], 'warnings' => []];
    }

    return builder_pro_render_page($validation['data'], builder_pro_admin_context($validation['data']));
}

function builder_pro_admin_save_page(string $slug, mixed $json, string $status = 'draft'): array
{
    return builder_pro_save_page($slug, $json, $status);
}

function builder_pro_admin_json_response(array $payload, int $statusCode = 200): void
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
    }

    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function builder_pro_admin_preview_document(string $html, string $css, string $title = 'Builder Pro Preview'): string
{
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow"><title>' . builder_pro_escape($title) . '</title>'
        . '<style>body{margin:0;background:#050505;color:#fff;font-family:Inter,Arial,sans-serif}.sbp-preview-root{min-height:100vh}.sbp-el{box-sizing:border-box}.sbp-type-button{display:inline-flex;align-items:center;justify-content:center;text-decoration:none;font-weight:800;padding:12px 18px}.container{max-width:1180px;margin-left:auto;margin-right:auto;width:100%}img.sbp-el{max-width:100%;height:auto;display:block}details{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:14px;padding:16px}summary{cursor:pointer;font-weight:800}</style>'
        . '<style>' . builder_pro_escape($css) . '</style></head><body><div class="sbp-preview-root">' . $html . '</div></body></html>';
}
