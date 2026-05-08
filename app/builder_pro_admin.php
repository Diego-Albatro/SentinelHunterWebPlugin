<?php
declare(strict_types=1);

require_once __DIR__ . '/builder_pro_storage.php';
require_once __DIR__ . '/builder_pro_renderer.php';
require_once __DIR__ . '/media_library.php';

function builder_pro_admin_page_slugs(): array
{
    $slugs = [];
    foreach (builder_pro_known_page_slugs() as $slug) {
        $slugs[$slug] = builder_pro_page_title($slug);
    }

    return $slugs;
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
        'builder_pro_preview' => true,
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

function builder_pro_admin_list_media_assets(int $limit = 80): array
{
    $limit = max(1, min(200, $limit));
    try {
        $stmt = db()->query("SHOW TABLES LIKE 'media_assets'");
        if (!$stmt->fetchColumn()) {
            return ['ok' => false, 'message' => 'Media table is not available.', 'media' => []];
        }

        $sql = 'SELECT id, original_name, title, file_path, mime_type, file_size, category, alt_text, created_at
                FROM media_assets
                WHERE COALESCE(is_archived, 0) = 0
                ORDER BY created_at DESC, id DESC
                LIMIT ' . (int)$limit;
        $rows = db()->query($sql)->fetchAll();
    } catch (Throwable) {
        return ['ok' => false, 'message' => 'Media assets could not be loaded.', 'media' => []];
    }

    $media = [];
    foreach ($rows as $row) {
        $asset = builder_pro_admin_format_media_asset($row);
        if ($asset !== null) {
            $media[] = $asset;
        }
    }

    return ['ok' => true, 'message' => 'Media assets loaded.', 'media' => $media];
}

function builder_pro_admin_format_media_asset(?array $row): ?array
{
    if ($row === null) {
        return null;
    }

    $path = (string)($row['file_path'] ?? '');
    if (!builder_pro_validate_media_path($path)) {
        return null;
    }

    $title = trim((string)($row['title'] ?? ''));
    $originalName = trim((string)($row['original_name'] ?? ''));
    if ($title === '') {
        $title = $originalName !== '' ? $originalName : basename($path);
    }

    return [
        'id' => (int)($row['id'] ?? 0),
        'title' => $title,
        'original_name' => $originalName,
        'file_path' => $path,
        'path' => $path,
        'mime_type' => (string)($row['mime_type'] ?? ''),
        'file_size' => (int)($row['file_size'] ?? 0),
        'category' => (string)($row['category'] ?? 'misc'),
        'alt_text' => (string)($row['alt_text'] ?? ''),
        'created_at' => (string)($row['created_at'] ?? ''),
    ];
}

function builder_pro_admin_upload_metadata_errors(array $file): array
{
    $errors = [];
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 5 * 1024 * 1024) {
        $errors[] = 'Image must be 5MB or smaller.';
    }

    $originalName = basename((string)($file['name'] ?? 'image'));
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!isset(media_allowed_mime_types()[$extension])) {
        $errors[] = 'Only JPG, JPEG, PNG, and WebP images are allowed.';
    }

    return $errors;
}

function builder_pro_admin_upload_media(array $file, string $category, string $altText, int $adminId): array
{
    $metadataErrors = builder_pro_admin_upload_metadata_errors($file);
    if ($metadataErrors !== []) {
        return ['ok' => false, 'message' => 'Media upload was rejected.', 'errors' => $metadataErrors, 'media' => null];
    }

    try {
        [$errors, $asset] = media_handle_upload($file, $category, $altText, $adminId);
    } catch (Throwable $exception) {
        error_log('Builder Pro media upload failed: ' . $exception->getMessage());
        return ['ok' => false, 'message' => 'Media upload could not be completed.', 'errors' => ['Media upload could not be completed.'], 'media' => null];
    }
    if ($errors !== [] || !is_array($asset)) {
        return ['ok' => false, 'message' => 'Media upload was rejected.', 'errors' => $errors !== [] ? $errors : ['Media asset could not be created.'], 'media' => null];
    }

    $formatted = builder_pro_admin_format_media_asset($asset);
    if ($formatted === null) {
        return ['ok' => false, 'message' => 'Uploaded media path was not safe for Builder Pro.', 'errors' => ['Uploaded media path was not safe for Builder Pro.'], 'media' => null];
    }

    return ['ok' => true, 'message' => 'Image uploaded.', 'errors' => [], 'media' => $formatted];
}

function builder_pro_admin_save_page(string $slug, mixed $json, string $status = 'draft'): array
{
    return builder_pro_save_page($slug, $json, $status);
}

function builder_pro_admin_find_node(array $element, string $nodeId): ?array
{
    if ((string)($element['id'] ?? '') === $nodeId) {
        return $element;
    }

    foreach (($element['children'] ?? []) as $child) {
        if (!is_array($child)) {
            continue;
        }
        $found = builder_pro_admin_find_node($child, $nodeId);
        if ($found !== null) {
            return $found;
        }
    }

    return null;
}

function builder_pro_admin_find_parent_info(array $element, string $nodeId): ?array
{
    foreach (($element['children'] ?? []) as $index => $child) {
        if (!is_array($child)) {
            continue;
        }
        if ((string)($child['id'] ?? '') === $nodeId) {
            return ['parent' => $element, 'node' => $child, 'index' => $index];
        }
        $found = builder_pro_admin_find_parent_info($child, $nodeId);
        if ($found !== null) {
            return $found;
        }
    }

    return null;
}

function builder_pro_admin_patch_node(array &$element, string $nodeId, array $patch): bool
{
    if ((string)($element['id'] ?? '') === $nodeId) {
        if (array_key_exists('name', $patch)) {
            $name = builder_pro_sanitize_text($patch['name']);
            if ($name !== '' && !builder_pro_string_has_unsafe_code($name)) {
                $element['name'] = substr($name, 0, 180);
            }
        }

        if (isset($patch['settings']) && is_array($patch['settings'])) {
            $element['settings'] = is_array($element['settings'] ?? null) ? $element['settings'] : [];
            foreach (['content', 'style', 'advanced', 'responsive'] as $group) {
                if (array_key_exists($group, $patch['settings']) && is_array($patch['settings'][$group])) {
                    $element['settings'][$group] = builder_pro_admin_clean_patch_value($patch['settings'][$group]);
                }
            }
            foreach (['content', 'style', 'advanced', 'responsive'] as $group) {
                if (!isset($element['settings'][$group]) || !is_array($element['settings'][$group])) {
                    $element['settings'][$group] = [];
                }
            }
        }

        return true;
    }

    foreach ($element['children'] ?? [] as $index => $child) {
        if (!is_array($child)) {
            continue;
        }
        if (builder_pro_admin_patch_node($child, $nodeId, $patch)) {
            $element['children'][$index] = $child;
            return true;
        }
    }

    return false;
}

function builder_pro_admin_clean_patch_value(mixed $value): mixed
{
    if (is_array($value)) {
        $clean = [];
        foreach ($value as $key => $item) {
            $clean[is_string($key) ? substr(preg_replace('/[^a-zA-Z0-9_-]+/', '_', $key) ?: '', 0, 80) : $key] = builder_pro_admin_clean_patch_value($item);
        }

        return $clean;
    }
    if (is_string($value)) {
        return str_replace("\0", '', $value);
    }
    if (is_int($value) || is_float($value) || is_bool($value) || $value === null) {
        return $value;
    }

    return '';
}

function builder_pro_admin_validate_node_patch(array $patch): array
{
    $errors = [];
    foreach (array_keys($patch) as $key) {
        if (!in_array($key, ['name', 'settings'], true)) {
            $errors[] = 'Patch contains an unsupported field.';
        }
    }
    if (isset($patch['settings'])) {
        if (!is_array($patch['settings'])) {
            $errors[] = 'Patch settings must be an object.';
        } else {
            foreach (array_keys($patch['settings']) as $group) {
                if (!in_array($group, ['content', 'style', 'advanced', 'responsive'], true)) {
                    $errors[] = 'Patch contains an unsupported settings group.';
                }
            }
        }
    }
    if (isset($patch['name']) && (!is_string($patch['name']) || builder_pro_string_has_unsafe_code($patch['name']))) {
        $errors[] = 'Patch name contains unsafe content.';
    }

    return $errors;
}

function builder_pro_admin_save_node(string $slug, string $nodeId, mixed $patch): array
{
    $nodeId = trim($nodeId);
    if ($nodeId === '' || !preg_match('/^[a-zA-Z0-9_-]{1,140}$/', $nodeId)) {
        return ['ok' => false, 'saved' => false, 'message' => 'A valid node id is required.', 'errors' => ['A valid node id is required.']];
    }

    $decodedPatch = builder_pro_decode_json($patch);
    if (!($decodedPatch['ok'] ?? false) || !is_array($decodedPatch['data'] ?? null)) {
        return ['ok' => false, 'saved' => false, 'message' => 'Element patch must be valid JSON.', 'errors' => $decodedPatch['errors'] ?? ['Invalid patch JSON.']];
    }
    $patchData = $decodedPatch['data'];
    $patchErrors = builder_pro_admin_validate_node_patch($patchData);
    if ($patchErrors !== []) {
        return ['ok' => false, 'saved' => false, 'message' => 'Element patch is not valid.', 'errors' => $patchErrors];
    }

    $load = builder_pro_load_page($slug);
    $page = is_array($load['page'] ?? null) ? $load['page'] : null;
    if ($page === null) {
        return ['ok' => false, 'saved' => false, 'message' => 'Builder page could not be loaded.', 'errors' => ['Builder page could not be loaded.']];
    }
    if (builder_pro_admin_find_node($page['tree'] ?? [], $nodeId) === null) {
        return ['ok' => false, 'saved' => false, 'message' => 'Element was not found.', 'errors' => ['Element was not found.']];
    }

    $patched = builder_pro_admin_patch_node($page['tree'], $nodeId, $patchData);
    if (!$patched) {
        return ['ok' => false, 'saved' => false, 'message' => 'Element was not patched.', 'errors' => ['Element was not patched.']];
    }

    $errors = builder_pro_validate_page_json($page);
    if ($errors !== []) {
        return ['ok' => false, 'saved' => false, 'message' => 'Patched page failed validation.', 'errors' => $errors, 'page' => $page];
    }

    $save = builder_pro_save_page($slug, $page, (string)($page['page']['status'] ?? 'draft'));
    if (!($save['ok'] ?? false) || !($save['saved'] ?? false)) {
        return $save;
    }

    $savedPage = is_array($save['page'] ?? null) ? $save['page'] : $page;
    return array_merge($save, [
        'message' => 'Element saved.',
        'node' => builder_pro_admin_find_node($savedPage['tree'] ?? [], $nodeId),
        'page' => $savedPage,
    ]);
}

function builder_pro_admin_default_widget_node(string $widgetType): ?array
{
    $widgetType = strtolower(trim($widgetType));
    $widgetType = preg_replace('/[^a-z0-9_]+/', '_', $widgetType) ?: '';

    $typeMap = [
        'feature_grid' => 'repeater',
        'pricing' => 'repeater',
        'faq' => 'faq',
        'cta' => 'container',
        'code_snippet' => 'code_snippet',
    ];
    $type = $typeMap[$widgetType] ?? $widgetType;
    if (!in_array($type, builder_pro_allowed_element_types(), true)) {
        return null;
    }

    $node = builder_pro_default_element($type);
    $node['name'] = match ($widgetType) {
        'feature_grid' => 'Feature Grid',
        'pricing' => 'Pricing',
        'faq' => 'FAQ',
        'cta' => 'CTA Block',
        'code_snippet' => 'Code Snippet',
        default => ucwords(str_replace('_', ' ', $type)),
    };

    if ($widgetType === 'feature_grid') {
        $node['settings']['content'] = [
            'component_type' => 'feature_grid',
            'items' => [
                ['title' => 'Signal Coverage', 'body' => 'Describe the signal or feature.', 'tag' => 'Detect'],
                ['title' => 'Response Path', 'body' => 'Add another capability visitors can scan quickly.', 'tag' => 'Respond'],
                ['title' => 'Audit Trail', 'body' => 'Summarize the evidence or reporting value.', 'tag' => 'Report'],
            ],
        ];
    }

    if ($widgetType === 'pricing') {
        $node['settings']['content'] = [
            'component_type' => 'pricing',
            'items' => [
                ['name' => 'Pilot', 'price' => 'Manual', 'note' => 'Scoped review for one environment.', 'features' => ['Scanner setup', 'Findings summary', 'License portal access'], 'button_text' => 'Start Pilot', 'button_url' => '/pilot-review.php'],
                ['name' => 'Team', 'price' => 'Custom', 'note' => 'Expanded review and support.', 'features' => ['Multiple assets', 'Priority remediation notes', 'Admin reporting'], 'button_text' => 'Contact Sales', 'button_url' => '/contact.php', 'highlighted' => true],
                ['name' => 'Enterprise', 'price' => 'Custom', 'note' => 'Operational security workflows.', 'features' => ['Custom onboarding', 'Governance support', 'Quarterly review'], 'button_text' => 'Book Review', 'button_url' => '/contact.php'],
            ],
        ];
    }

    if ($widgetType === 'faq') {
        $node['settings']['content'] = [
            'items' => [
                ['question' => 'What can I edit here?', 'answer' => 'Update the question and answer content from the sidebar or JSON tab.'],
                ['question' => 'Can I add more FAQ rows?', 'answer' => 'Use the JSON tab for repeated rows until the component editor is expanded.'],
            ],
        ];
    }

    if ($widgetType === 'cta') {
        $makeChild = static function (string $childType, string $name, array $content): array {
            $child = builder_pro_default_element($childType);
            $child['name'] = $name;
            $child['settings']['content'] = array_merge($child['settings']['content'] ?? [], $content);
            return $child;
        };
        $node['settings']['style'] = array_merge(['display' => 'flex', 'flex_direction' => 'column', 'gap' => '14px', 'background_color' => '#121217', 'radius' => '18px'], $node['settings']['style'] ?? []);
        $node['settings']['advanced']['padding'] = '28px';
        $node['children'] = [
            $makeChild('heading', 'CTA Heading', ['text' => 'Ready to strengthen your security review?']),
            $makeChild('text', 'CTA Text', ['text' => 'Add a clear next step for SentinelHunter visitors.']),
            $makeChild('button', 'CTA Button', ['button_text' => 'Start Pilot Review', 'button_url' => '/pilot-review.php']),
        ];
    }

    return $node;
}

function builder_pro_admin_insert_index(array $children, string $position, string $beforeNodeId = '', string $afterNodeId = ''): int
{
    foreach ($children as $index => $child) {
        if (!is_array($child)) {
            continue;
        }
        $id = (string)($child['id'] ?? '');
        if ($beforeNodeId !== '' && $id === $beforeNodeId) {
            return $index;
        }
        if ($afterNodeId !== '' && $id === $afterNodeId) {
            return $index + 1;
        }
    }

    if ($position === 'start' || $position === 'before') {
        return 0;
    }
    if (preg_match('/^\d{1,4}$/', $position)) {
        return max(0, min((int)$position, count($children)));
    }

    return count($children);
}

function builder_pro_admin_insert_node(array &$element, string $parentNodeId, array $node, string $position = 'end', string $beforeNodeId = '', string $afterNodeId = ''): bool
{
    if ((string)($element['id'] ?? '') === $parentNodeId) {
        $element['children'] = is_array($element['children'] ?? null) ? array_values($element['children']) : [];
        $index = builder_pro_admin_insert_index($element['children'], $position, $beforeNodeId, $afterNodeId);
        array_splice($element['children'], $index, 0, [$node]);
        return true;
    }

    foreach ($element['children'] ?? [] as $index => $child) {
        if (!is_array($child)) {
            continue;
        }
        if (builder_pro_admin_insert_node($child, $parentNodeId, $node, $position, $beforeNodeId, $afterNodeId)) {
            $element['children'][$index] = $child;
            return true;
        }
    }

    return false;
}

function builder_pro_admin_remove_node(array &$element, string $nodeId, ?array &$removed = null): bool
{
    foreach ($element['children'] ?? [] as $index => $child) {
        if (!is_array($child)) {
            continue;
        }
        if ((string)($child['id'] ?? '') === $nodeId) {
            $removed = $child;
            array_splice($element['children'], $index, 1);
            return true;
        }
        if (builder_pro_admin_remove_node($child, $nodeId, $removed)) {
            $element['children'][$index] = $child;
            return true;
        }
    }

    return false;
}

function builder_pro_admin_tree_contains_node(array $element, string $nodeId): bool
{
    if ((string)($element['id'] ?? '') === $nodeId) {
        return true;
    }
    foreach ($element['children'] ?? [] as $child) {
        if (is_array($child) && builder_pro_admin_tree_contains_node($child, $nodeId)) {
            return true;
        }
    }

    return false;
}

function builder_pro_admin_add_node(string $slug, string $parentNodeId, string $widgetType, string $position = 'end', string $beforeNodeId = '', string $afterNodeId = ''): array
{
    $parentNodeId = trim($parentNodeId);
    if ($parentNodeId === '' || !preg_match('/^[a-zA-Z0-9_-]{1,140}$/', $parentNodeId)) {
        return ['ok' => false, 'saved' => false, 'message' => 'A valid parent node is required.', 'errors' => ['A valid parent node is required.']];
    }

    $node = builder_pro_admin_default_widget_node($widgetType);
    if ($node === null) {
        return ['ok' => false, 'saved' => false, 'message' => 'Widget type is not supported.', 'errors' => ['Widget type is not supported.']];
    }

    $load = builder_pro_load_page($slug);
    $page = is_array($load['page'] ?? null) ? $load['page'] : null;
    if ($page === null) {
        return ['ok' => false, 'saved' => false, 'message' => 'Builder page could not be loaded.', 'errors' => ['Builder page could not be loaded.']];
    }

    $parent = builder_pro_admin_find_node($page['tree'] ?? [], $parentNodeId);
    if ($parent === null) {
        return ['ok' => false, 'saved' => false, 'message' => 'Parent element was not found.', 'errors' => ['Parent element was not found.']];
    }
    if (!builder_pro_can_contain_child((string)($parent['type'] ?? ''), (string)($node['type'] ?? ''))) {
        return ['ok' => false, 'saved' => false, 'message' => 'This widget cannot be placed inside the selected element.', 'errors' => ['Invalid child placement.']];
    }

    if (!builder_pro_admin_insert_node($page['tree'], $parentNodeId, $node, $position, $beforeNodeId, $afterNodeId)) {
        return ['ok' => false, 'saved' => false, 'message' => 'Widget could not be inserted.', 'errors' => ['Widget could not be inserted.']];
    }

    $errors = builder_pro_validate_page_json($page);
    if ($errors !== []) {
        return ['ok' => false, 'saved' => false, 'message' => 'Updated page failed validation.', 'errors' => $errors, 'page' => $page];
    }

    $save = builder_pro_save_page($slug, $page, (string)($page['page']['status'] ?? 'draft'));
    if (!($save['ok'] ?? false) || !($save['saved'] ?? false)) {
        return $save;
    }

    $savedPage = is_array($save['page'] ?? null) ? $save['page'] : $page;
    return array_merge($save, [
        'message' => 'Widget added.',
        'node' => builder_pro_admin_find_node($savedPage['tree'] ?? [], (string)$node['id']),
        'node_id' => (string)$node['id'],
        'placement' => 'inside',
        'page' => $savedPage,
    ]);
}

function builder_pro_admin_add_node_at_target(string $slug, string $targetNodeId, string $widgetType, string $placement): array
{
    $targetNodeId = trim($targetNodeId);
    $placement = strtolower(trim($placement));
    if ($targetNodeId === '' || !preg_match('/^[a-zA-Z0-9_-]{1,140}$/', $targetNodeId)) {
        return ['ok' => false, 'saved' => false, 'message' => 'A valid target node is required.', 'errors' => ['A valid target node is required.']];
    }
    if (!in_array($placement, ['inside', 'before', 'after'], true)) {
        return ['ok' => false, 'saved' => false, 'message' => 'Drop placement must be inside, before, or after.', 'errors' => ['Invalid drop placement.']];
    }

    $node = builder_pro_admin_default_widget_node($widgetType);
    if ($node === null) {
        return ['ok' => false, 'saved' => false, 'message' => 'Widget type is not supported.', 'errors' => ['Widget type is not supported.']];
    }

    $load = builder_pro_load_page($slug);
    $page = is_array($load['page'] ?? null) ? $load['page'] : null;
    if ($page === null || !is_array($page['tree'] ?? null)) {
        return ['ok' => false, 'saved' => false, 'message' => 'Builder page could not be loaded.', 'errors' => ['Builder page could not be loaded.']];
    }

    $target = builder_pro_admin_find_node($page['tree'], $targetNodeId);
    if ($target === null) {
        return ['ok' => false, 'saved' => false, 'message' => 'Drop target was not found.', 'errors' => ['Drop target was not found.']];
    }

    $parentNodeId = $targetNodeId;
    $position = 'end';
    $beforeNodeId = '';
    $afterNodeId = '';
    if ($placement === 'inside') {
        if (!builder_pro_can_contain_child((string)($target['type'] ?? ''), (string)($node['type'] ?? ''))) {
            return ['ok' => false, 'saved' => false, 'message' => 'This widget cannot be placed inside that canvas element.', 'errors' => ['Invalid child placement.']];
        }
    } else {
        if ((string)($page['tree']['id'] ?? '') === $targetNodeId) {
            return ['ok' => false, 'saved' => false, 'message' => 'Widgets cannot be dropped before or after the root page.', 'errors' => ['Invalid root placement.']];
        }
        $parentInfo = builder_pro_admin_find_parent_info($page['tree'], $targetNodeId);
        if ($parentInfo === null || !is_array($parentInfo['parent'] ?? null)) {
            return ['ok' => false, 'saved' => false, 'message' => 'Drop target parent was not found.', 'errors' => ['Drop target parent was not found.']];
        }
        $parent = $parentInfo['parent'];
        if (!builder_pro_can_contain_child((string)($parent['type'] ?? ''), (string)($node['type'] ?? ''))) {
            return ['ok' => false, 'saved' => false, 'message' => 'This widget cannot be placed next to that canvas element.', 'errors' => ['Invalid sibling placement.']];
        }
        $parentNodeId = (string)($parent['id'] ?? '');
        $position = $placement;
        $beforeNodeId = $placement === 'before' ? $targetNodeId : '';
        $afterNodeId = $placement === 'after' ? $targetNodeId : '';
    }

    if (!builder_pro_admin_insert_node($page['tree'], $parentNodeId, $node, $position, $beforeNodeId, $afterNodeId)) {
        return ['ok' => false, 'saved' => false, 'message' => 'Widget could not be inserted at that canvas position.', 'errors' => ['Widget could not be inserted.']];
    }

    $errors = builder_pro_validate_page_json($page);
    if ($errors !== []) {
        return ['ok' => false, 'saved' => false, 'message' => 'Updated page failed validation.', 'errors' => $errors, 'page' => $page];
    }

    $save = builder_pro_save_page($slug, $page, (string)($page['page']['status'] ?? 'draft'));
    if (!($save['ok'] ?? false) || !($save['saved'] ?? false)) {
        return $save;
    }

    $savedPage = is_array($save['page'] ?? null) ? $save['page'] : $page;
    return array_merge($save, [
        'message' => 'Widget added.',
        'node' => builder_pro_admin_find_node($savedPage['tree'] ?? [], (string)$node['id']),
        'node_id' => (string)$node['id'],
        'target_node_id' => $targetNodeId,
        'placement' => $placement,
        'page' => $savedPage,
    ]);
}

function builder_pro_admin_delete_node(string $slug, string $nodeId): array
{
    $nodeId = trim($nodeId);
    if ($nodeId === '' || !preg_match('/^[a-zA-Z0-9_-]{1,140}$/', $nodeId)) {
        return ['ok' => false, 'saved' => false, 'message' => 'A valid node id is required.', 'errors' => ['A valid node id is required.']];
    }

    $load = builder_pro_load_page($slug);
    $page = is_array($load['page'] ?? null) ? $load['page'] : null;
    if ($page === null || !is_array($page['tree'] ?? null)) {
        return ['ok' => false, 'saved' => false, 'message' => 'Builder page could not be loaded.', 'errors' => ['Builder page could not be loaded.']];
    }

    if ((string)($page['tree']['id'] ?? '') === $nodeId) {
        return ['ok' => false, 'saved' => false, 'message' => 'The root page cannot be deleted.', 'errors' => ['The root page cannot be deleted.']];
    }

    $node = builder_pro_admin_find_node($page['tree'], $nodeId);
    if ($node === null) {
        return ['ok' => false, 'saved' => false, 'message' => 'Block was not found.', 'errors' => ['Block was not found.']];
    }

    $nodeType = (string)($node['type'] ?? '');
    if (in_array($nodeType, ['global_header', 'global_footer'], true)) {
        return ['ok' => false, 'saved' => false, 'message' => 'Global header and footer blocks cannot be deleted here.', 'errors' => ['Protected global block.']];
    }

    $parentInfo = builder_pro_admin_find_parent_info($page['tree'], $nodeId);
    $nextNodeId = is_array($parentInfo['parent'] ?? null) ? (string)($parentInfo['parent']['id'] ?? '') : '';
    $removed = null;
    if (!builder_pro_admin_remove_node($page['tree'], $nodeId, $removed) || $removed === null) {
        return ['ok' => false, 'saved' => false, 'message' => 'Block could not be deleted.', 'errors' => ['Block could not be deleted.']];
    }

    $errors = builder_pro_validate_page_json($page);
    if ($errors !== []) {
        return ['ok' => false, 'saved' => false, 'message' => 'Page failed validation after deletion.', 'errors' => $errors, 'page' => $page];
    }

    $save = builder_pro_save_page($slug, $page, (string)($page['page']['status'] ?? 'draft'));
    if (!($save['ok'] ?? false) || !($save['saved'] ?? false)) {
        return $save;
    }

    $savedPage = is_array($save['page'] ?? null) ? $save['page'] : $page;
    return array_merge($save, [
        'message' => 'Block deleted.',
        'node_id' => $nodeId,
        'next_node_id' => $nextNodeId,
        'page' => $savedPage,
    ]);
}

function builder_pro_admin_move_node(string $slug, string $nodeId, string $targetParentId, string $position = 'end', string $beforeNodeId = '', string $afterNodeId = ''): array
{
    $nodeId = trim($nodeId);
    $targetParentId = trim($targetParentId);
    foreach (['node' => $nodeId, 'target parent' => $targetParentId] as $label => $id) {
        if ($id === '' || !preg_match('/^[a-zA-Z0-9_-]{1,140}$/', $id)) {
            return ['ok' => false, 'saved' => false, 'message' => 'A valid ' . $label . ' id is required.', 'errors' => ['A valid ' . $label . ' id is required.']];
        }
    }

    $load = builder_pro_load_page($slug);
    $page = is_array($load['page'] ?? null) ? $load['page'] : null;
    if ($page === null || !is_array($page['tree'] ?? null)) {
        return ['ok' => false, 'saved' => false, 'message' => 'Builder page could not be loaded.', 'errors' => ['Builder page could not be loaded.']];
    }

    if ((string)($page['tree']['id'] ?? '') === $nodeId) {
        return ['ok' => false, 'saved' => false, 'message' => 'The root page cannot be moved.', 'errors' => ['The root page cannot be moved.']];
    }

    $node = builder_pro_admin_find_node($page['tree'], $nodeId);
    $targetParent = builder_pro_admin_find_node($page['tree'], $targetParentId);
    if ($node === null || $targetParent === null) {
        return ['ok' => false, 'saved' => false, 'message' => 'Move source or target was not found.', 'errors' => ['Move source or target was not found.']];
    }
    if (builder_pro_admin_tree_contains_node($node, $targetParentId)) {
        return ['ok' => false, 'saved' => false, 'message' => 'Cannot move an element inside itself.', 'errors' => ['Cyclic nesting is not allowed.']];
    }
    if (!builder_pro_can_contain_child((string)($targetParent['type'] ?? ''), (string)($node['type'] ?? ''))) {
        return ['ok' => false, 'saved' => false, 'message' => 'That element cannot be moved into the selected target.', 'errors' => ['Invalid child placement.']];
    }

    $removed = null;
    if (!builder_pro_admin_remove_node($page['tree'], $nodeId, $removed) || $removed === null) {
        return ['ok' => false, 'saved' => false, 'message' => 'Element could not be removed from its current location.', 'errors' => ['Element could not be moved.']];
    }
    if (!builder_pro_admin_insert_node($page['tree'], $targetParentId, $removed, $position, $beforeNodeId, $afterNodeId)) {
        return ['ok' => false, 'saved' => false, 'message' => 'Element could not be inserted into the target.', 'errors' => ['Element could not be moved.']];
    }

    $errors = builder_pro_validate_page_json($page);
    if ($errors !== []) {
        return ['ok' => false, 'saved' => false, 'message' => 'Moved page failed validation.', 'errors' => $errors, 'page' => $page];
    }

    $save = builder_pro_save_page($slug, $page, (string)($page['page']['status'] ?? 'draft'));
    if (!($save['ok'] ?? false) || !($save['saved'] ?? false)) {
        return $save;
    }

    $savedPage = is_array($save['page'] ?? null) ? $save['page'] : $page;
    return array_merge($save, [
        'message' => 'Element moved.',
        'node' => builder_pro_admin_find_node($savedPage['tree'] ?? [], $nodeId),
        'page' => $savedPage,
    ]);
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

function builder_pro_admin_store_preview(array $render): ?string
{
    if (session_status() !== PHP_SESSION_ACTIVE || !($render['ok'] ?? false)) {
        return null;
    }

    try {
        $token = bin2hex(random_bytes(16));
    } catch (Throwable) {
        $token = substr(hash('sha256', microtime(true) . serialize($render)), 0, 32);
    }

    $_SESSION['builder_pro_preview_cache'] = is_array($_SESSION['builder_pro_preview_cache'] ?? null)
        ? $_SESSION['builder_pro_preview_cache']
        : [];
    $_SESSION['builder_pro_preview_cache'][$token] = [
        'html' => (string)($render['html'] ?? ''),
        'css' => (string)($render['css'] ?? ''),
        'created_at' => time(),
    ];

    if (count($_SESSION['builder_pro_preview_cache']) > 6) {
        $_SESSION['builder_pro_preview_cache'] = array_slice($_SESSION['builder_pro_preview_cache'], -6, null, true);
    }

    return $token;
}

function builder_pro_admin_cached_preview(string $token): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE || !preg_match('/^[a-f0-9]{32}$/', $token)) {
        return null;
    }

    $cache = $_SESSION['builder_pro_preview_cache'] ?? [];
    if (!is_array($cache) || !is_array($cache[$token] ?? null)) {
        return null;
    }

    $entry = $cache[$token];
    if ((time() - (int)($entry['created_at'] ?? 0)) > 1800) {
        unset($_SESSION['builder_pro_preview_cache'][$token]);
        return null;
    }

    return [
        'html' => (string)($entry['html'] ?? ''),
        'css' => (string)($entry['css'] ?? ''),
    ];
}

function builder_pro_admin_preview_document(string $html, string $css, string $title = 'Builder Pro Preview'): string
{
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow"><title>' . builder_pro_escape($title) . '</title>'
        . '<link rel="stylesheet" href="/assets/css/builder-pro.css"></head><body class="sbp-preview-document"><div class="sbp-rendered-preview">' . $html . '</div></body></html>';
}
