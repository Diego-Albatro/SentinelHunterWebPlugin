<?php
declare(strict_types=1);

require_once __DIR__ . '/media_library.php';

function media_manager_columns_available(): bool
{
    foreach (['title', 'is_archived', 'replaced_by_asset_id', 'updated_at'] as $column) {
        if (!media_library_column_exists($column)) {
            return false;
        }
    }

    return true;
}

function media_manager_validate_category(string $category): string
{
    return media_normalize_category($category);
}

function media_manager_asset(int $assetId): ?array
{
    return media_asset_by_id($assetId);
}

function media_manager_assets(array $filters = []): array
{
    if (!cms_tables_available()) {
        return [];
    }

    $where = [];
    $params = [];
    $archiveFilter = (string)($filters['archive'] ?? 'active');
    if (media_library_column_exists('is_archived')) {
        if ($archiveFilter === 'archived') {
            $where[] = 'is_archived = 1';
        } elseif ($archiveFilter !== 'all') {
            $where[] = 'is_archived = 0';
        }
    }

    $category = trim((string)($filters['category'] ?? ''));
    if ($category !== '' && in_array($category, media_allowed_categories(), true)) {
        $where[] = 'category = :category';
        $params[':category'] = $category;
    }

    $search = trim((string)($filters['q'] ?? ''));
    if ($search !== '') {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $search) . '%';
        $searchFields = ['original_name', 'stored_name', 'file_path', 'mime_type', 'category', 'alt_text'];
        if (media_library_column_exists('title')) {
            $searchFields[] = 'title';
        }
        $pieces = [];
        foreach ($searchFields as $index => $field) {
            $placeholder = ':search_' . $index;
            $pieces[] = $field . ' LIKE ' . $placeholder;
            $params[$placeholder] = $like;
        }
        $where[] = '(' . implode(' OR ', $pieces) . ')';
    }

    $sql = 'SELECT * FROM media_assets';
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY created_at DESC, id DESC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function media_manager_update_metadata(int $assetId, array $data, int $adminId): array
{
    if (!media_manager_columns_available()) {
        return ['CMS-7 media columns are missing. Import database/phase_cms7_schema.sql first.'];
    }

    $asset = media_asset_by_id($assetId);
    if ($asset === null) {
        return ['Media asset was not found.'];
    }

    $title = trim((string)($data['title'] ?? ''));
    $altText = trim((string)($data['alt_text'] ?? ''));
    $category = media_manager_validate_category((string)($data['category'] ?? 'misc'));

    $stmt = db()->prepare(
        'UPDATE media_assets
         SET title = :title,
             alt_text = :alt_text,
             category = :category,
             updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $stmt->execute([
        ':title' => $title !== '' ? substr($title, 0, 255) : null,
        ':alt_text' => $altText !== '' ? substr($altText, 0, 255) : null,
        ':category' => $category,
        ':id' => $assetId,
    ]);

    audit_log('cms.media_metadata_updated', ['media_id' => $assetId, 'category' => $category], 'admin', null, $adminId);

    return [];
}

function media_manager_archive_asset(int $assetId, int $adminId): array
{
    return media_manager_set_archive_state($assetId, true, $adminId);
}

function media_manager_unarchive_asset(int $assetId, int $adminId): array
{
    return media_manager_set_archive_state($assetId, false, $adminId);
}

function media_manager_set_archive_state(int $assetId, bool $archived, int $adminId): array
{
    if (!media_manager_columns_available()) {
        return ['CMS-7 media columns are missing. Import database/phase_cms7_schema.sql first.'];
    }

    $asset = media_asset_by_id($assetId);
    if ($asset === null) {
        return ['Media asset was not found.'];
    }

    $stmt = db()->prepare('UPDATE media_assets SET is_archived = :is_archived, updated_at = UTC_TIMESTAMP() WHERE id = :id');
    $stmt->execute([':is_archived' => $archived ? 1 : 0, ':id' => $assetId]);
    audit_log($archived ? 'cms.media_archived' : 'cms.media_unarchived', ['media_id' => $assetId, 'usage_count' => count(media_manager_find_usage((string)$asset['file_path']))], 'admin', null, $adminId);

    return [];
}

function media_manager_replace_asset(int $assetId, array $file, string $category, string $altText, int $adminId): array
{
    if (!media_manager_columns_available()) {
        return [['CMS-7 media columns are missing. Import database/phase_cms7_schema.sql first.'], null];
    }

    $oldAsset = media_asset_by_id($assetId);
    if ($oldAsset === null) {
        return [['Media asset was not found.'], null];
    }

    [$errors, $newAsset] = media_handle_upload($file, $category, $altText, $adminId);
    if ($errors !== [] || !is_array($newAsset)) {
        return [$errors, null];
    }

    $title = trim((string)($oldAsset['title'] ?? $oldAsset['original_name'] ?? ''));
    $stmt = db()->prepare(
        'UPDATE media_assets
         SET is_archived = 1,
             replaced_by_asset_id = :replacement_id,
             updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $stmt->execute([':replacement_id' => (int)$newAsset['id'], ':id' => $assetId]);

    $newStmt = db()->prepare('UPDATE media_assets SET title = :title, updated_at = UTC_TIMESTAMP() WHERE id = :id');
    $newStmt->execute([':title' => $title !== '' ? substr($title, 0, 255) : null, ':id' => (int)$newAsset['id']]);

    audit_log('cms.media_replaced', ['media_id' => $assetId, 'replacement_media_id' => (int)$newAsset['id'], 'usage_count' => count(media_manager_find_usage((string)$oldAsset['file_path']))], 'admin', null, $adminId);

    return [[], media_asset_by_id((int)$newAsset['id'])];
}

function media_manager_asset_usage(int $assetId): array
{
    $asset = media_asset_by_id($assetId);
    if ($asset === null) {
        return [];
    }

    return media_manager_find_usage((string)$asset['file_path']);
}

function media_manager_find_usage(string $filePath): array
{
    $filePath = trim($filePath);
    if ($filePath === '' || !cms_tables_available()) {
        return [];
    }

    $usage = [];
    $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $filePath) . '%';

    $stmt = db()->prepare(
        "SELECT p.slug AS page_slug, s.id AS section_id, s.section_key, 'image_path' AS source
         FROM site_sections s
         INNER JOIN site_pages p ON p.id = s.page_id
         WHERE s.image_path = :file_path
         UNION ALL
         SELECT p.slug AS page_slug, s.id AS section_id, s.section_key, 'background_image' AS source
         FROM site_sections s
         INNER JOIN site_pages p ON p.id = s.page_id
         WHERE s.background_image = :file_path_background"
    );
    $stmt->execute([':file_path' => $filePath, ':file_path_background' => $filePath]);
    foreach ($stmt->fetchAll() as $row) {
        $usage[] = [
            'type' => 'section',
            'source' => (string)$row['source'],
            'page_slug' => (string)$row['page_slug'],
            'section_id' => (int)$row['section_id'],
            'section_key' => (string)$row['section_key'],
            'label' => (string)$row['page_slug'] . ' / ' . (string)$row['section_key'] . ' / ' . (string)$row['source'],
        ];
    }

    $contentStmt = db()->prepare(
        "SELECT p.slug AS page_slug, s.id AS section_id, s.section_key
         FROM site_sections s
         INNER JOIN site_pages p ON p.id = s.page_id
         WHERE s.content_json LIKE :needle"
    );
    $contentStmt->execute([':needle' => $like]);
    foreach ($contentStmt->fetchAll() as $row) {
        $usage[] = [
            'type' => 'section',
            'source' => 'content_json',
            'page_slug' => (string)$row['page_slug'],
            'section_id' => (int)$row['section_id'],
            'section_key' => (string)$row['section_key'],
            'label' => (string)$row['page_slug'] . ' / ' . (string)$row['section_key'] . ' / content_json',
        ];
    }

    $settingStmt = db()->prepare("SELECT setting_key FROM site_theme_settings WHERE setting_value LIKE :needle ORDER BY setting_key ASC");
    $settingStmt->execute([':needle' => $like]);
    foreach ($settingStmt->fetchAll() as $row) {
        $usage[] = [
            'type' => 'theme_setting',
            'source' => 'setting_value',
            'setting_key' => (string)$row['setting_key'],
            'label' => 'Theme setting / ' . (string)$row['setting_key'],
        ];
    }

    return $usage;
}

function media_manager_safe_asset(?array $asset): ?array
{
    if ($asset === null) {
        return null;
    }

    $asset['category'] = media_manager_validate_category((string)($asset['category'] ?? 'misc'));
    $asset['is_archived'] = (int)($asset['is_archived'] ?? 0);
    $asset['title'] = trim((string)($asset['title'] ?? ''));
    $asset['alt_text'] = trim((string)($asset['alt_text'] ?? ''));

    return $asset;
}

function media_manager_format_size(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }

    return number_format(max(0, $bytes) / 1024, 1) . ' KB';
}
