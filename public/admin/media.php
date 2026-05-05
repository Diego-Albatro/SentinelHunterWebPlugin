<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/site_editor.php';
require_once __DIR__ . '/../../app/media_library.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$errors = [];
$saved = (string)($_GET['saved'] ?? '') === '1';

if (is_post_request()) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        try {
            $assetId = (int)($_POST['asset_id'] ?? 0);
            $errors = array_merge($errors, media_update_asset($assetId, $_POST, (int)$admin['id']));
            if ($errors === []) {
                redirect_to('/admin/media.php?saved=1');
            }
        } catch (Throwable $exception) {
            error_log('Media update failed: ' . $exception->getMessage());
            $errors[] = 'Media asset could not be saved.';
        }
    }
}

$assets = [];
if (cms_tables_available()) {
    try {
        $assets = media_assets_all();
    } catch (Throwable $exception) {
        error_log('Media library load failed: ' . $exception->getMessage());
        $errors[] = 'Media library is temporarily unavailable.';
    }
} else {
    $errors[] = 'CMS tables are missing. Import database/phase_cms1_schema.sql first.';
}

render_admin_header('Media Library');
?>
<section class="admin-hero">
    <p class="eyebrow">Website Editor</p>
    <h1>Media Library</h1>
    <p>Upload and manage images for page sections, backgrounds, cards, and icons.</p>
</section>

<?php if ($saved): ?>
    <div class="alert alert--success" role="status">Media asset saved.</div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Media notice.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2>Uploaded Media</h2>
        <a class="button button--primary" href="<?= e(site_url('/admin/media_upload.php')) ?>">Upload Image</a>
    </div>
    <?php if ($assets === []): ?>
        <p>No media assets have been uploaded yet.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>Preview</th>
                    <th>Path</th>
                    <th>Type</th>
                    <th>Alt / Category</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($assets as $asset): ?>
                    <tr>
                        <td><img class="admin-media-thumb" src="<?= e(asset_url($asset['file_path'])) ?>" alt="<?= e((string)($asset['alt_text'] ?? 'Uploaded image')) ?>"></td>
                        <td>
                            <code><?= e($asset['file_path']) ?></code><br>
                            <small><?= e($asset['original_name']) ?></small>
                        </td>
                        <td><?= e($asset['mime_type']) ?><br><small><?= e(number_format(((int)$asset['file_size']) / 1024, 1)) ?> KB</small></td>
                        <td>
                            <strong><?= e((string)($asset['category'] ?? 'misc')) ?></strong><br>
                            <small><?= e((string)($asset['alt_text'] ?? 'No alt text')) ?></small>
                        </td>
                        <td>
                            <form class="admin-form admin-inline-edit-form" method="post" action="<?= e(site_url('/admin/media.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="asset_id" value="<?= e((string)$asset['id']) ?>">
                                <label>
                                    <span>Alt text</span>
                                    <input type="text" name="alt_text" value="<?= e((string)($asset['alt_text'] ?? '')) ?>" maxlength="255">
                                </label>
                                <label>
                                    <span>Category</span>
                                    <select name="category">
                                        <?php foreach (media_allowed_categories() as $category): ?>
                                            <option value="<?= e($category) ?>" <?= (string)($asset['category'] ?? '') === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <button class="button button--ghost" type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
render_admin_footer();
