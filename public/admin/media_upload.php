<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/site_editor.php';
require_once __DIR__ . '/../../app/media_library.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$errors = [];
$uploaded = null;
$old = [
    'category' => media_allowed_categories()[0],
    'alt_text' => '',
];

if (is_post_request()) {
    $old['category'] = media_normalize_category((string)($_POST['category'] ?? 'misc'));
    $old['alt_text'] = trim((string)($_POST['alt_text'] ?? ''));

    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        try {
            [$uploadErrors, $asset] = media_handle_upload($_FILES['image'] ?? [], $old['category'], $old['alt_text'], (int)$admin['id']);
            $errors = array_merge($errors, $uploadErrors);
            if ($errors === []) {
                $uploaded = $asset;
                $old = ['category' => 'backgrounds', 'alt_text' => ''];
            }
        } catch (Throwable $exception) {
            error_log('Media upload failed: ' . $exception->getMessage());
            $errors[] = 'Image could not be uploaded.';
        }
    }
}

render_admin_header('Upload Media');
?>
<section class="admin-hero">
    <p class="eyebrow">Media Library</p>
    <h1>Upload Image</h1>
    <p>Upload safe JPG, PNG, or WebP images for website sections and backgrounds.</p>
</section>

<?php if (is_array($uploaded)): ?>
    <div class="alert alert--success" role="status">
        Image uploaded. Path: <code><?= e($uploaded['file_path']) ?></code>
    </div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Upload failed.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2>New Image</h2>
        <span>5MB max</span>
    </div>
    <form class="admin-form" method="post" action="<?= e(site_url('/admin/media_upload.php')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="admin-form-grid">
            <label>
                <span>Image file</span>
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
                <input type="text" name="alt_text" value="<?= e($old['alt_text']) ?>" maxlength="255">
            </label>
        </div>
        <div class="upload-preview" data-upload-preview hidden>
            <img alt="">
            <span></span>
        </div>
        <p class="form-note">SVG, PHP, scripts, executables, and HTML files are not allowed in the CMS media library.</p>
        <div class="admin-actions">
            <button class="button button--primary" type="submit">Upload Image</button>
            <a class="button button--ghost" href="<?= e(site_url('/admin/media.php')) ?>">Back to Media</a>
        </div>
    </form>
</section>
<?php
render_admin_footer();
