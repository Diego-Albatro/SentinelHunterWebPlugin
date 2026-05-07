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
$slug = builder_pro_normalize_slug((string)($_POST['slug'] ?? $_POST['page'] ?? 'home'));
$builderJson = (string)($_POST['builder_json'] ?? '');
$nodeId = (string)($_POST['node_id'] ?? '');
$nodePatch = (string)($_POST['patch'] ?? '');
$parentNodeId = (string)($_POST['parent_node_id'] ?? '');
$targetNodeId = (string)($_POST['target_node_id'] ?? '');
$targetParentId = (string)($_POST['target_parent_id'] ?? '');
$widgetType = (string)($_POST['widget_type'] ?? '');
$position = (string)($_POST['position'] ?? 'end');
$placement = (string)($_POST['placement'] ?? '');
$beforeNodeId = (string)($_POST['before_node_id'] ?? '');
$afterNodeId = (string)($_POST['after_node_id'] ?? '');

try {
    match ($action) {
        'load_page' => builder_pro_api_load_page($slug),
        'save_page' => builder_pro_api_save_page($slug, $builderJson, (string)($_POST['status'] ?? 'draft')),
        'save_node' => builder_pro_api_save_node($slug, $nodeId, $nodePatch),
        'add_node' => builder_pro_api_add_node($slug, $parentNodeId, $targetNodeId, $widgetType, $position, $placement, $beforeNodeId, $afterNodeId),
        'delete_node' => builder_pro_api_delete_node($slug, $nodeId),
        'move_node' => builder_pro_api_move_node($slug, $nodeId, $targetParentId, $position, $beforeNodeId, $afterNodeId),
        'list_media' => builder_pro_api_list_media(),
        'upload_media' => builder_pro_api_upload_media(),
        'validate_json' => builder_pro_api_validate_json($builderJson),
        'render_preview' => builder_pro_api_render_preview($builderJson),
        'reset_sample' => builder_pro_api_reset_sample($slug),
        default => builder_pro_admin_json_response(['ok' => false, 'message' => 'Unknown Builder Pro action.'], 400),
    };
} catch (Throwable) {
    builder_pro_admin_json_response(['ok' => false, 'message' => 'Builder Pro request failed.'], 500);
}

function builder_pro_api_list_media(): void
{
    $result = builder_pro_admin_list_media_assets();
    builder_pro_admin_json_response([
        'ok' => (bool)($result['ok'] ?? false),
        'message' => (string)($result['message'] ?? ''),
        'media' => $result['media'] ?? [],
    ], ($result['ok'] ?? false) ? 200 : 422);
}

function builder_pro_api_upload_media(): void
{
    $admin = current_admin();
    $adminId = is_array($admin) ? (int)($admin['id'] ?? 0) : 0;
    $file = $_FILES['media_file'] ?? $_FILES['file'] ?? null;
    if (!is_array($file)) {
        builder_pro_admin_json_response([
            'ok' => false,
            'message' => 'Choose an image file to upload.',
            'errors' => ['Choose an image file to upload.'],
        ], 422);
    }

    $category = media_normalize_category((string)($_POST['category'] ?? 'pages'));
    $altText = trim((string)($_POST['alt_text'] ?? ''));
    $result = builder_pro_admin_upload_media($file, $category, $altText, $adminId);

    builder_pro_admin_json_response([
        'ok' => (bool)($result['ok'] ?? false),
        'message' => (string)($result['message'] ?? (($result['ok'] ?? false) ? 'Image uploaded.' : 'Image upload failed.')),
        'media' => $result['media'] ?? null,
        'errors' => $result['errors'] ?? [],
    ], ($result['ok'] ?? false) ? 200 : 422);
}

function builder_pro_api_load_page(string $slug): void
{
    $load = builder_pro_admin_load_page($slug);
    builder_pro_admin_json_response([
        'ok' => (bool)($load['ok'] ?? false),
        'message' => ($load['warning'] ?? '') !== '' ? (string)$load['warning'] : 'Builder page loaded.',
        'page' => $load['page'] ?? null,
        'source' => (string)($load['source'] ?? ''),
        'storage_state' => (string)($load['storage_state'] ?? ''),
        'source_label' => (string)($load['source_label'] ?? ''),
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
        'storage_state' => ($result['saved'] ?? false) ? 'storage_ready' : 'sample_mode',
        'source_label' => (string)($result['source_label'] ?? (is_array($result['page'] ?? null) ? builder_pro_page_source_label($result['page'], ($result['saved'] ?? false) ? 'storage_ready' : 'sample_mode') : '')),
        'warning' => (string)($result['warning'] ?? ''),
        'page' => $result['page'] ?? null,
        'errors' => $result['errors'] ?? [],
    ], ($result['ok'] ?? false) ? 200 : 422);
}

function builder_pro_api_save_node(string $slug, string $nodeId, string $patch): void
{
    $result = builder_pro_admin_save_node($slug, $nodeId, $patch);
    builder_pro_admin_json_response([
        'ok' => (bool)($result['ok'] ?? false),
        'message' => (string)($result['message'] ?? (($result['ok'] ?? false) ? 'Element saved.' : 'Element could not be saved.')),
        'saved' => (bool)($result['saved'] ?? false),
        'storage_state' => ($result['saved'] ?? false) ? 'storage_ready' : 'sample_mode',
        'source_label' => (string)($result['source_label'] ?? (is_array($result['page'] ?? null) ? builder_pro_page_source_label($result['page'], ($result['saved'] ?? false) ? 'storage_ready' : 'sample_mode') : '')),
        'node' => $result['node'] ?? null,
        'page' => $result['page'] ?? null,
        'errors' => $result['errors'] ?? [],
    ], ($result['ok'] ?? false) ? 200 : 422);
}

function builder_pro_api_add_node(string $slug, string $parentNodeId, string $targetNodeId, string $widgetType, string $position, string $placement, string $beforeNodeId, string $afterNodeId): void
{
    $result = trim($targetNodeId) !== ''
        ? builder_pro_admin_add_node_at_target($slug, $targetNodeId, $widgetType, $placement)
        : builder_pro_admin_add_node($slug, $parentNodeId, $widgetType, $position, $beforeNodeId, $afterNodeId);
    builder_pro_admin_json_response([
        'ok' => (bool)($result['ok'] ?? false),
        'message' => (string)($result['message'] ?? (($result['ok'] ?? false) ? 'Widget added.' : 'Widget could not be added.')),
        'saved' => (bool)($result['saved'] ?? false),
        'storage_state' => ($result['saved'] ?? false) ? 'storage_ready' : 'sample_mode',
        'source_label' => (string)($result['source_label'] ?? (is_array($result['page'] ?? null) ? builder_pro_page_source_label($result['page'], ($result['saved'] ?? false) ? 'storage_ready' : 'sample_mode') : '')),
        'node' => $result['node'] ?? null,
        'node_id' => (string)($result['node_id'] ?? (($result['node']['id'] ?? '') ?: '')),
        'placement' => (string)($result['placement'] ?? ''),
        'page' => $result['page'] ?? null,
        'errors' => $result['errors'] ?? [],
    ], ($result['ok'] ?? false) ? 200 : 422);
}

function builder_pro_api_delete_node(string $slug, string $nodeId): void
{
    $result = builder_pro_admin_delete_node($slug, $nodeId);
    builder_pro_admin_json_response([
        'ok' => (bool)($result['ok'] ?? false),
        'message' => (string)($result['message'] ?? (($result['ok'] ?? false) ? 'Block deleted.' : 'Block could not be deleted.')),
        'saved' => (bool)($result['saved'] ?? false),
        'storage_state' => ($result['saved'] ?? false) ? 'storage_ready' : 'sample_mode',
        'source_label' => (string)($result['source_label'] ?? (is_array($result['page'] ?? null) ? builder_pro_page_source_label($result['page'], ($result['saved'] ?? false) ? 'storage_ready' : 'sample_mode') : '')),
        'node_id' => (string)($result['node_id'] ?? $nodeId),
        'next_node_id' => (string)($result['next_node_id'] ?? ''),
        'page' => $result['page'] ?? null,
        'errors' => $result['errors'] ?? [],
    ], ($result['ok'] ?? false) ? 200 : 422);
}

function builder_pro_api_move_node(string $slug, string $nodeId, string $targetParentId, string $position, string $beforeNodeId, string $afterNodeId): void
{
    $result = builder_pro_admin_move_node($slug, $nodeId, $targetParentId, $position, $beforeNodeId, $afterNodeId);
    builder_pro_admin_json_response([
        'ok' => (bool)($result['ok'] ?? false),
        'message' => (string)($result['message'] ?? (($result['ok'] ?? false) ? 'Element moved.' : 'Element could not be moved.')),
        'saved' => (bool)($result['saved'] ?? false),
        'storage_state' => ($result['saved'] ?? false) ? 'storage_ready' : 'sample_mode',
        'source_label' => (string)($result['source_label'] ?? (is_array($result['page'] ?? null) ? builder_pro_page_source_label($result['page'], ($result['saved'] ?? false) ? 'storage_ready' : 'sample_mode') : '')),
        'node' => $result['node'] ?? null,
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
        'preview_url' => builder_pro_api_preview_url($render),
        'warnings' => $render['warnings'] ?? [],
    ]);
}

function builder_pro_api_reset_sample(string $slug): void
{
    $sample = builder_pro_seed_page_json($slug);
    $render = builder_pro_admin_render_preview($sample);
    builder_pro_admin_json_response([
        'ok' => true,
        'message' => 'Page-specific Builder Pro starter JSON loaded.',
        'page' => $sample,
        'storage_state' => builder_pro_page_exists($slug) ? 'storage_ready' : (builder_pro_table_available() ? 'missing_record' : 'sample_mode'),
        'source_label' => builder_pro_page_source_label($sample, builder_pro_page_exists($slug) ? 'storage_ready' : (builder_pro_table_available() ? 'missing_record' : 'sample_mode')),
        'document' => builder_pro_admin_preview_document((string)($render['html'] ?? ''), (string)($render['css'] ?? '')),
        'preview_url' => ($render['ok'] ?? false) ? builder_pro_api_preview_url($render) : '',
    ]);
}

function builder_pro_api_preview_url(array $render): string
{
    $token = builder_pro_admin_store_preview($render);
    if ($token === null) {
        return '';
    }

    return site_url('/admin/builder-pro-preview.php?token=' . rawurlencode($token));
}
