<?php
declare(strict_types=1);

function media_allowed_categories(): array
{
    return ['backgrounds', 'pages', 'icons', 'misc'];
}

function media_allowed_mime_types(): array
{
    return [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];
}

function media_upload_root(): string
{
    return BASE_PATH . '/public/uploads';
}

function media_category_path(string $category): string
{
    $category = media_normalize_category($category);

    return media_upload_root() . '/' . $category;
}

function media_normalize_category(string $category): string
{
    $category = strtolower(trim($category));

    return in_array($category, media_allowed_categories(), true) ? $category : 'misc';
}

function media_assets_all(): array
{
    if (!cms_tables_available()) {
        return [];
    }

    $stmt = db()->query('SELECT * FROM media_assets ORDER BY created_at DESC, id DESC');

    return $stmt->fetchAll();
}

function media_asset_by_id(int $id): ?array
{
    if ($id <= 0 || !cms_tables_available()) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM media_assets WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $asset = $stmt->fetch();

    return is_array($asset) ? $asset : null;
}

function media_update_asset(int $id, array $input, int $adminId): array
{
    $asset = media_asset_by_id($id);
    if ($asset === null) {
        return ['Media asset was not found.'];
    }

    $category = media_normalize_category((string)($input['category'] ?? 'misc'));
    $altText = trim((string)($input['alt_text'] ?? ''));

    $stmt = db()->prepare(
        'UPDATE media_assets
         SET category = :category,
             alt_text = :alt_text
         WHERE id = :id'
    );
    $stmt->execute([
        ':category' => $category,
        ':alt_text' => $altText !== '' ? substr($altText, 0, 255) : null,
        ':id' => $id,
    ]);

    audit_log('cms.media_updated', ['media_id' => $id], 'admin', null, $adminId);

    return [];
}

function media_handle_upload(array $file, string $category, string $altText, int $adminId): array
{
    $errors = [];
    $category = media_normalize_category($category);

    if (!cms_tables_available()) {
        return [['CMS media table is not available.'], null];
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return [['Choose an image file to upload.'], null];
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 5 * 1024 * 1024) {
        $errors[] = 'Image must be 5MB or smaller.';
    }

    $originalName = basename((string)($file['name'] ?? 'image'));
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = media_allowed_mime_types();
    if (!isset($allowed[$extension])) {
        $errors[] = 'Only JPG, JPEG, PNG, and WebP images are allowed.';
    }

    $tmpName = (string)($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        $errors[] = 'Uploaded file could not be verified.';
    }

    $mimeType = '';
    if ($errors === []) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = (string)$finfo->file($tmpName);
        if ($mimeType !== ($allowed[$extension] ?? '')) {
            $errors[] = 'Uploaded image MIME type does not match the file extension.';
        }
    }

    if ($errors !== []) {
        audit_log('cms.media_upload_rejected', ['category' => $category, 'extension' => $extension], 'admin', null, $adminId);
        return [$errors, null];
    }

    $targetDir = media_category_path($category);
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        return [['Upload directory is not available.'], null];
    }

    $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
    $targetPath = $targetDir . '/' . $storedName;
    if (file_exists($targetPath)) {
        return [['Could not create a unique upload filename. Please try again.'], null];
    }

    if (!move_uploaded_file($tmpName, $targetPath)) {
        return [['Image could not be stored.'], null];
    }

    $webPath = '/uploads/' . $category . '/' . $storedName;
    $stmt = db()->prepare(
        'INSERT INTO media_assets
         (original_name, stored_name, file_path, mime_type, file_size, category, alt_text, uploaded_by_admin_id, created_at)
         VALUES
         (:original_name, :stored_name, :file_path, :mime_type, :file_size, :category, :alt_text, :uploaded_by_admin_id, UTC_TIMESTAMP())'
    );
    $stmt->execute([
        ':original_name' => substr($originalName, 0, 255),
        ':stored_name' => $storedName,
        ':file_path' => $webPath,
        ':mime_type' => $mimeType,
        ':file_size' => $size,
        ':category' => $category,
        ':alt_text' => trim($altText) !== '' ? substr(trim($altText), 0, 255) : null,
        ':uploaded_by_admin_id' => $adminId,
    ]);

    $assetId = (int)db()->lastInsertId();
    audit_log('cms.media_uploaded', ['media_id' => $assetId, 'category' => $category, 'mime_type' => $mimeType], 'admin', null, $adminId);

    return [[], media_asset_by_id($assetId)];
}
