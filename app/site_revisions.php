<?php
declare(strict_types=1);

function cms_revisions_available(): bool
{
    if (defined('SITE_EDITOR_DISABLE_DB') && SITE_EDITOR_DISABLE_DB === true) {
        return false;
    }

    static $available = null;
    if ($available !== null) {
        return $available;
    }

    try {
        $stmt = db()->query(
            "SELECT table_name
             FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_name = 'site_revisions'
             LIMIT 1"
        );
        $available = (bool)$stmt->fetch();
    } catch (Throwable $exception) {
        error_log('CMS revision table check failed: ' . $exception->getMessage());
        $available = false;
    }

    return $available;
}

function cms_create_revision(
    string $entityType,
    ?int $entityId,
    ?string $entityKey,
    ?string $pageSlug,
    string $actionType,
    mixed $snapshot,
    ?string $label = null
): ?int {
    if (!cms_revisions_available()) {
        return null;
    }

    $entityType = cms_revision_safe_key($entityType, 80);
    $entityKey = cms_revision_nullable_key($entityKey, 190);
    $pageSlug = cms_revision_nullable_key($pageSlug, 100);
    $actionType = cms_revision_safe_key($actionType, 80);
    $label = cms_revision_nullable_text($label, 255);
    $adminId = cms_revision_current_admin_id();

    if ($entityType === '' || $actionType === '') {
        return null;
    }

    $snapshotJson = cms_safe_json_snapshot($snapshot);
    if ($snapshotJson === '') {
        return null;
    }

    $stmt = db()->prepare(
        'INSERT INTO site_revisions
         (entity_type, entity_id, entity_key, page_slug, revision_label, action_type, snapshot_json, created_by_admin_id, created_at)
         VALUES
         (:entity_type, :entity_id, :entity_key, :page_slug, :revision_label, :action_type, :snapshot_json, :created_by_admin_id, UTC_TIMESTAMP())'
    );
    $stmt->execute([
        ':entity_type' => $entityType,
        ':entity_id' => $entityId !== null && $entityId > 0 ? $entityId : null,
        ':entity_key' => $entityKey,
        ':page_slug' => $pageSlug,
        ':revision_label' => $label,
        ':action_type' => $actionType,
        ':snapshot_json' => $snapshotJson,
        ':created_by_admin_id' => $adminId,
    ]);

    $revisionId = (int)db()->lastInsertId();
    audit_log('cms.revision_created', ['revision_id' => $revisionId, 'entity_type' => $entityType, 'action_type' => $actionType], 'admin', null, $adminId);

    return $revisionId;
}

function cms_revision_snapshot_section(int $sectionId, string $actionType, ?string $label = null): ?int
{
    if ($sectionId <= 0 || !function_exists('site_editor_admin_section_by_id')) {
        return null;
    }

    $section = site_editor_admin_section_by_id($sectionId);
    if (!is_array($section)) {
        return null;
    }

    return cms_create_revision(
        'section',
        (int)$section['id'],
        (string)$section['section_key'],
        (string)($section['page_slug'] ?? ''),
        $actionType,
        $section,
        $label ?? 'Section snapshot: ' . (string)($section['title'] ?? $section['section_key'])
    );
}

function cms_revision_snapshot_page(int $pageId, string $actionType, ?string $label = null): ?int
{
    if ($pageId <= 0 || !function_exists('site_editor_admin_sections_for_page')) {
        return null;
    }

    $page = cms_revision_page_by_id($pageId);
    if (!is_array($page)) {
        return null;
    }

    $snapshot = [
        'page' => $page,
        'sections' => site_editor_admin_sections_for_page($pageId),
    ];

    return cms_create_revision(
        'page',
        (int)$page['id'],
        (string)$page['slug'],
        (string)$page['slug'],
        $actionType,
        $snapshot,
        $label ?? 'Page snapshot: ' . (string)$page['title']
    );
}

function cms_revision_snapshot_theme_group(string $groupKey, array $settings, string $actionType, ?string $label = null): ?int
{
    $groupKey = cms_revision_safe_key($groupKey, 80);
    if ($groupKey === '') {
        return null;
    }

    return cms_create_revision(
        'theme_group',
        null,
        $groupKey,
        null,
        $actionType,
        ['group' => $groupKey, 'settings' => $settings],
        $label ?? 'Theme group snapshot: ' . $groupKey
    );
}

function cms_get_revisions(array $filters = []): array
{
    if (!cms_revisions_available()) {
        return [];
    }

    $where = [];
    $params = [];

    foreach (['entity_type', 'page_slug', 'action_type'] as $field) {
        $value = trim((string)($filters[$field] ?? ''));
        if ($value === '') {
            continue;
        }
        $where[] = $field . ' = :' . $field;
        $params[':' . $field] = cms_revision_safe_key($value, $field === 'page_slug' ? 100 : 80);
    }

    if (isset($filters['entity_id']) && (int)$filters['entity_id'] > 0) {
        $where[] = 'entity_id = :entity_id';
        $params[':entity_id'] = (int)$filters['entity_id'];
    }

    $sql = 'SELECT * FROM site_revisions';
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY created_at DESC, id DESC LIMIT 100';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function cms_get_revision(int $id): ?array
{
    if ($id <= 0 || !cms_revisions_available()) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM site_revisions WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $revision = $stmt->fetch();

    return is_array($revision) ? $revision : null;
}

function cms_restore_revision(int $revisionId): array
{
    $revision = cms_get_revision($revisionId);
    if ($revision === null) {
        return ['Revision was not found.'];
    }

    $snapshot = json_decode((string)$revision['snapshot_json'], true);
    if (!is_array($snapshot)) {
        return ['Revision snapshot is invalid.'];
    }

    $entityType = (string)$revision['entity_type'];
    try {
        if ($entityType === 'section') {
            cms_restore_section_revision($snapshot);
        } elseif ($entityType === 'page') {
            cms_restore_page_revision($snapshot);
        } elseif ($entityType === 'theme_group') {
            cms_restore_theme_group_revision($snapshot);
        } elseif ($entityType === 'page_order') {
            cms_restore_page_order_revision($snapshot);
        } else {
            return ['This revision type cannot be restored.'];
        }

        audit_log('cms.revision_restored', ['revision_id' => $revisionId, 'entity_type' => $entityType], 'admin', null, cms_revision_current_admin_id());
        return [];
    } catch (Throwable $exception) {
        error_log('CMS revision restore failed: ' . $exception->getMessage());
        return ['Revision could not be restored.'];
    }
}

function cms_safe_json_snapshot(mixed $data): string
{
    $filtered = cms_revision_filter_sensitive($data);

    try {
        return json_encode($filtered, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    } catch (Throwable $exception) {
        error_log('CMS revision snapshot encode failed: ' . $exception->getMessage());
        return '';
    }
}

function cms_restore_section_revision(array $snapshot): void
{
    $id = (int)($snapshot['id'] ?? 0);
    if ($id <= 0) {
        throw new RuntimeException('Missing section id.');
    }

    $stmt = db()->prepare(
        'UPDATE site_sections
         SET section_key = :section_key,
             section_type = :section_type,
             title = :title,
             subtitle = :subtitle,
             eyebrow = :eyebrow,
             body = :body,
             highlight_text = :highlight_text,
             image_path = :image_path,
             background_image = :background_image,
             button_primary_text = :button_primary_text,
             button_primary_url = :button_primary_url,
             button_secondary_text = :button_secondary_text,
             button_secondary_url = :button_secondary_url,
             content_json = :content_json,
             is_enabled = :is_enabled,
             sort_order = :sort_order,
             updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $stmt->execute([
        ':section_key' => (string)($snapshot['section_key'] ?? ''),
        ':section_type' => (string)($snapshot['section_type'] ?? ''),
        ':title' => cms_revision_nullable_text($snapshot['title'] ?? null, 255),
        ':subtitle' => cms_revision_nullable_text($snapshot['subtitle'] ?? null),
        ':eyebrow' => cms_revision_nullable_text($snapshot['eyebrow'] ?? null, 255),
        ':body' => cms_revision_nullable_text($snapshot['body'] ?? null),
        ':highlight_text' => cms_revision_nullable_text($snapshot['highlight_text'] ?? null, 255),
        ':image_path' => cms_revision_nullable_text($snapshot['image_path'] ?? null, 500),
        ':background_image' => cms_revision_nullable_text($snapshot['background_image'] ?? null, 500),
        ':button_primary_text' => cms_revision_nullable_text($snapshot['button_primary_text'] ?? null, 255),
        ':button_primary_url' => cms_revision_nullable_text($snapshot['button_primary_url'] ?? null, 500),
        ':button_secondary_text' => cms_revision_nullable_text($snapshot['button_secondary_text'] ?? null, 255),
        ':button_secondary_url' => cms_revision_nullable_text($snapshot['button_secondary_url'] ?? null, 500),
        ':content_json' => cms_revision_nullable_text($snapshot['content_json'] ?? null),
        ':is_enabled' => (int)($snapshot['is_enabled'] ?? 1),
        ':sort_order' => (int)($snapshot['sort_order'] ?? 0),
        ':id' => $id,
    ]);
}

function cms_restore_page_revision(array $snapshot): void
{
    $page = is_array($snapshot['page'] ?? null) ? $snapshot['page'] : $snapshot;
    $id = (int)($page['id'] ?? 0);
    if ($id <= 0) {
        throw new RuntimeException('Missing page id.');
    }

    $stmt = db()->prepare(
        'UPDATE site_pages
         SET title = :title,
             meta_title = :meta_title,
             meta_description = :meta_description,
             is_published = :is_published,
             sort_order = :sort_order,
             updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $stmt->execute([
        ':title' => (string)($page['title'] ?? ''),
        ':meta_title' => cms_revision_nullable_text($page['meta_title'] ?? null, 255),
        ':meta_description' => cms_revision_nullable_text($page['meta_description'] ?? null),
        ':is_published' => (int)($page['is_published'] ?? 1),
        ':sort_order' => (int)($page['sort_order'] ?? 0),
        ':id' => $id,
    ]);
}

function cms_restore_page_order_revision(array $snapshot): void
{
    $sections = is_array($snapshot['sections'] ?? null) ? $snapshot['sections'] : [];
    $stmt = db()->prepare('UPDATE site_sections SET sort_order = :sort_order, updated_at = UTC_TIMESTAMP() WHERE id = :id');
    foreach ($sections as $section) {
        if (!is_array($section) || (int)($section['id'] ?? 0) <= 0) {
            continue;
        }
        $stmt->execute([':sort_order' => (int)($section['sort_order'] ?? 0), ':id' => (int)$section['id']]);
    }
}

function cms_restore_theme_group_revision(array $snapshot): void
{
    $settings = is_array($snapshot['settings'] ?? null) ? $snapshot['settings'] : [];
    if ($settings === []) {
        throw new RuntimeException('Missing theme settings.');
    }

    $stmt = db()->prepare(
        'INSERT INTO site_theme_settings (setting_key, setting_value, created_at, updated_at)
         VALUES (:setting_key, :setting_value, UTC_TIMESTAMP(), UTC_TIMESTAMP())
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = UTC_TIMESTAMP()'
    );
    foreach ($settings as $key => $value) {
        $key = cms_revision_safe_key((string)$key, 150);
        if ($key === '') {
            continue;
        }
        $stmt->execute([':setting_key' => $key, ':setting_value' => is_scalar($value) ? (string)$value : null]);
    }
}

function cms_revision_page_by_id(int $pageId): ?array
{
    $stmt = db()->prepare('SELECT * FROM site_pages WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $pageId]);
    $page = $stmt->fetch();

    return is_array($page) ? $page : null;
}

function cms_revision_theme_settings_for_group(string $group): array
{
    if (!function_exists('theme_builder_definitions') || !function_exists('theme_builder_settings')) {
        return [];
    }

    $settings = theme_builder_settings();
    $groupSettings = [];
    foreach (theme_builder_definitions() as $key => $definition) {
        if ((string)($definition['group'] ?? '') === $group && array_key_exists($key, $settings)) {
            $groupSettings[$key] = $settings[$key];
        }
    }

    return $groupSettings;
}

function cms_revision_filter_sensitive(mixed $value): mixed
{
    if (!is_array($value)) {
        return $value;
    }

    $filtered = [];
    foreach ($value as $key => $item) {
        $keyString = strtolower((string)$key);
        if (
            str_contains($keyString, 'password') ||
            str_contains($keyString, 'secret') ||
            str_contains($keyString, 'token') ||
            str_contains($keyString, 'license_key') ||
            str_contains($keyString, 'device_fingerprint')
        ) {
            $filtered[$key] = '[redacted]';
            continue;
        }

        $filtered[$key] = cms_revision_filter_sensitive($item);
    }

    return $filtered;
}

function cms_revision_safe_key(string $value, int $maxLength): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9_-]/', '', $value) ?? '';

    return substr($value, 0, $maxLength);
}

function cms_revision_nullable_key(?string $value, int $maxLength): ?string
{
    $value = cms_revision_safe_key((string)$value, $maxLength);

    return $value !== '' ? $value : null;
}

function cms_revision_nullable_text(mixed $value, int $maxLength = 0): ?string
{
    if ($value === null) {
        return null;
    }

    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }

    return $maxLength > 0 ? substr($value, 0, $maxLength) : $value;
}

function cms_revision_current_admin_id(): ?int
{
    if (!function_exists('current_admin')) {
        return null;
    }

    $admin = current_admin();

    return is_array($admin) ? (int)$admin['id'] : null;
}
