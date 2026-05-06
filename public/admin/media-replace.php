<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/site_editor.php';
require_once __DIR__ . '/../../app/media_library.php';
require_once __DIR__ . '/../../app/media_manager.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$asset = media_manager_safe_asset(media_manager_asset($id));
$usage = $asset !== null ? media_manager_asset_usage($id) : [];
$errors = [];
$replacement = null;
$old = [
    'category' => $asset['category'] ?? 'misc',
    'alt_text' => $asset['alt_text'] ?? '',
];

if ($asset === null) {
    http_response_code(404);
    $errors[] = 'Media asset was not found.';
}

if (is_post_request() && $asset !== null) {
    $old['category'] = media_manager_validate_category((string)($_POST['category'] ?? 'misc'));
    $old['alt_text'] = trim((string)($_POST['alt_text'] ?? ''));

    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } elseif (count($usage) > 0 && (string)($_POST['confirm_usage'] ?? '') !== '1') {
        $errors[] = 'This image is currently used. Confirm replacement before uploading.';
    } else {
        try {
            [$replaceErrors, $replacement] = media_manager_replace_asset($id, $_FILES['image'] ?? [], $old['category'], $old['alt_text'], (int)$admin['id']);
            $errors = array_merge($errors, $replaceErrors);
            if ($errors === [] && is_array($replacement)) {
                redirect_to('/admin/media.php?saved=1&archive=all');
            }
        } catch (Throwable $exception) {
            error_log('Media replacement failed: ' . $exception->getMessage());
            $errors[] = 'Replacement image could not be uploaded.';
        }
    }
}

render_admin_header('Replace Media');
?>
<section class="admin-hero">
    <p class="eyebrow">Media Manager</p>
    <h1>Replace Image</h1>
    <p>Upload a new image, archive the old asset row, and keep usage decisions manual.</p>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Replace notice.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($asset !== null): ?>
<section class="admin-panel media-edit-layout">
    <div class="media-edit-preview">
        <img src="<?= e(asset_url((string)$asset['file_path'])) ?>" alt="<?= e((string)($asset['alt_text'] ?: 'Uploaded image')) ?>">
        <p><code><?= e((string)$asset['file_path']) ?></code></p>
        <?php if ($usage !== []): ?>
            <div class="alert alert--warning" role="status">
                This asset has <?= e((string)count($usage)) ?> reference(s). Replacement will not rewrite pages automatically.
            </div>
        <?php endif; ?>
    </div>
    <form class="admin-form" method="post" action="<?= e(site_url('/admin/media-replace.php?id=' . (int)$asset['id'])) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e((string)$asset['id']) ?>">
        <div class="admin-form-grid">
            <label>
                <span>Replacement image</span>
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required data-upload-preview-input>
            </label>
            <label>
                <span>Category</span>
                <select name="category">
                    <?php foreach (media_allowed_categories() as $category): ?>
                        <option value="<?= e($category) ?>" <?= $old['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Alt text</span>
                <input type="text" name="alt_text" value="<?= e((string)$old['alt_text']) ?>" maxlength="255">
            </label>
        </div>
        <div class="upload-preview" data-upload-preview hidden>
            <img alt="">
            <span></span>
        </div>
        <?php if ($usage !== []): ?>
            <label class="checkbox-row">
                <input type="checkbox" name="confirm_usage" value="1">
                <span>I understand this image is currently used and page/theme references are not automatically changed.</span>
            </label>
        <?php endif; ?>
        <p class="form-note">Only JPG, JPEG, PNG, and WebP files up to 5MB are allowed. SVG and script-like uploads remain blocked.</p>
        <div class="admin-actions">
            <button class="button button--primary" type="submit">Upload Replacement</button>
            <a class="button button--ghost" href="<?= e(site_url('/admin/media-usage.php?id=' . (int)$asset['id'])) ?>">View Usage</a>
            <a class="button button--ghost" href="<?= e(site_url('/admin/media.php')) ?>">Back to Media</a>
        </div>
    </form>
</section>
<?php endif; ?>
<?php
render_admin_footer();
