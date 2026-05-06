<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/builder_pro_admin.php';

if (!admin_is_logged_in()) {
    builder_pro_admin_json_response(['ok' => false, 'message' => 'Admin login required.'], 401);
}

if (!is_post_request()) {
    builder_pro_admin_json_response(['ok' => false, 'message' => 'POST required.'], 405);
}

$token = (string)($_POST['csrf_token'] ?? '');
if (!csrf_token_is_valid($token)) {
    builder_pro_admin_json_response(['ok' => false, 'message' => 'Invalid CSRF token.'], 403);
}

$action = (string)($_POST['action'] ?? '');
$slug = builder_pro_normalize_slug((string)($_POST['page'] ?? 'home'));
$builderJson = (string)($_POST['builder_json'] ?? '');

try {
    match ($action) {
        'load_page' => builder_pro_api_load_page($slug),
        'save_page' => builder_pro_api_save_page($slug, $builderJson, (string)($_POST['status'] ?? 'draft')),
        'validate_json' => builder_pro_api_validate_json($builderJson),
        'render_preview' => builder_pro_api_render_preview($builderJson),
        'reset_sample' => builder_pro_api_reset_sample($slug),
        default => builder_pro_admin_json_response(['ok' => false, 'message' => 'Unknown Builder Pro action.'], 400),
    };
} catch (Throwable) {
    builder_pro_admin_json_response(['ok' => false, 'message' => 'Builder Pro request failed.'], 500);
}

function builder_pro_api_load_page(string $slug): void
{
    $load = builder_pro_admin_load_page($slug);
    builder_pro_admin_json_response([
        'ok' => (bool)($load['ok'] ?? false),
        'message' => ($load['warning'] ?? '') !== '' ? (string)$load['warning'] : 'Builder page loaded.',
        'page' => $load['page'] ?? null,
        'source' => (string)($load['source'] ?? ''),
        'saved' => (bool)($load['saved'] ?? false),
    ], ($load['ok'] ?? false) ? 200 : 422);
}

function builder_pro_api_save_page(string $slug, string $builderJson, string $status): void
{
    $result = builder_pro_admin_save_page($slug, $builderJson, $status);
    builder_pro_admin_json_response([
        'ok' => (bool)($result['ok'] ?? false),
        'message' => (string)($result['message'] ?? (($result['ok'] ?? false) ? 'Builder page saved.' : 'Builder page could not be saved.')),
        'saved' => (bool)($result['saved'] ?? false),
        'warning' => (string)($result['warning'] ?? ''),
        'page' => $result['page'] ?? null,
        'errors' => $result['errors'] ?? [],
    ], ($result['ok'] ?? false) ? 200 : 422);
}

function builder_pro_api_validate_json(string $builderJson): void
{
    $validation = builder_pro_admin_validate_json($builderJson);
    builder_pro_admin_json_response([
        'ok' => (bool)$validation['ok'],
        'message' => $validation['ok'] ? 'Builder JSON is valid.' : 'Builder JSON failed validation.',
        'errors' => $validation['errors'],
    ], $validation['ok'] ? 200 : 422);
}

function builder_pro_api_render_preview(string $builderJson): void
{
    $render = builder_pro_admin_render_preview($builderJson);
    if (!($render['ok'] ?? false)) {
        builder_pro_admin_json_response([
            'ok' => false,
            'message' => 'Preview could not be rendered.',
            'errors' => $render['errors'] ?? [],
        ], 422);
    }

    builder_pro_admin_json_response([
        'ok' => true,
        'message' => 'Preview rendered.',
        'html' => $render['html'],
        'css' => $render['css'],
        'document' => builder_pro_admin_preview_document((string)$render['html'], (string)$render['css']),
        'warnings' => $render['warnings'] ?? [],
    ]);
}

function builder_pro_api_reset_sample(string $slug): void
{
    $sample = builder_pro_page_for_slug($slug, builder_pro_load_sample_page());
    $render = builder_pro_admin_render_preview($sample);
    builder_pro_admin_json_response([
        'ok' => true,
        'message' => 'Sample Builder Pro JSON loaded.',
        'page' => $sample,
        'document' => builder_pro_admin_preview_document((string)($render['html'] ?? ''), (string)($render['css'] ?? '')),
    ]);
}
