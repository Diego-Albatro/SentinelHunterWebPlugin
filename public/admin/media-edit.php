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
$errors = [];
$saved = (string)($_GET['saved'] ?? '') === '1';

if ($asset === null) {
    http_response_code(404);
    $errors[] = 'Media asset was not found.';
}

if (is_post_request() && $asset !== null) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        try {
            $errors = array_merge($errors, media_manager_update_metadata($id, $_POST, (int)$admin['id']));
            if ($errors === []) {
                redirect_to('/admin/media-edit.php?id=' . $id . '&saved=1');
            }
        } catch (Throwable $exception) {
            error_log('Media metadata update failed: ' . $exception->getMessage());
            $errors[] = 'Media metadata could not be saved.';
        }
    }
    $asset = media_manager_safe_asset(media_manager_asset($id));
}

render_admin_header('Edit Media');
?>
<section class="admin-hero">
    <p class="eyebrow">Media Manager</p>
    <h1>Edit Media</h1>
    <p>Update searchable metadata for uploaded images without changing the file itself.</p>
</section>

<?php if ($saved): ?>
    <div class="alert alert--success" role="status">Media metadata saved.</div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Media edit notice.</strong>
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
        <img src="<?= e(asset_url((string)$asset['file_path'])) ?>" alt="<?= e((string)($asset['alt_text'] ?: $asset['title'] ?: 'Uploaded image')) ?>">
        <p><code><?= e((string)$asset['file_path']) ?></code></p>
    </div>
    <form class="admin-form" method="post" action="<?= e(site_url('/admin/media-edit.php?id=' . (int)$asset['id'])) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e((string)$asset['id']) ?>">
        <div class="admin-form-grid">
            <label>
                <span>Title</span>
                <input type="text" name="title" value="<?= e((string)($asset['title'] ?? '')) ?>" maxlength="255">
            </label>
            <label>
                <span>Category</span>
                <select name="category">
                    <?php foreach (media_allowed_categories() as $category): ?>
                        <option value="<?= e($category) ?>" <?= (string)$asset['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <label>
            <span>Alt text</span>
            <input type="text" name="alt_text" value="<?= e((string)($asset['alt_text'] ?? '')) ?>" maxlength="255">
        </label>
        <div class="admin-actions">
            <button class="button button--primary" type="submit">Save Metadata</button>
            <a class="button button--ghost" href="<?= e(site_url('/admin/media-usage.php?id=' . (int)$asset['id'])) ?>">View Usage</a>
            <a class="button button--ghost" href="<?= e(site_url('/admin/media.php')) ?>">Back to Media</a>
        </div>
    </form>
</section>
<?php endif; ?>
<?php
render_admin_footer();
