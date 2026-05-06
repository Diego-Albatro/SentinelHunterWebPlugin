<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/site_editor.php';
require_once __DIR__ . '/../../app/media_library.php';
require_once __DIR__ . '/../../app/media_manager.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$errors = [];
$saved = (string)($_GET['saved'] ?? '') === '1';
$archive = in_array((string)($_GET['archive'] ?? 'active'), ['active', 'archived', 'all'], true) ? (string)$_GET['archive'] : 'active';
$category = in_array((string)($_GET['category'] ?? ''), media_allowed_categories(), true) ? (string)$_GET['category'] : '';
$query = trim((string)($_GET['q'] ?? ''));

if (is_post_request()) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        try {
            $assetId = (int)($_POST['asset_id'] ?? 0);
            $action = (string)($_POST['action'] ?? '');
            if ($action === 'archive') {
                $usage = media_manager_asset_usage($assetId);
                if ($usage !== [] && (string)($_POST['confirm_archive'] ?? '') !== '1') {
                    $errors[] = 'This image is currently used. Confirm archive before continuing.';
                } else {
                    $errors = array_merge($errors, media_manager_archive_asset($assetId, (int)$admin['id']));
                }
            } elseif ($action === 'unarchive') {
                $errors = array_merge($errors, media_manager_unarchive_asset($assetId, (int)$admin['id']));
            } else {
                $errors[] = 'Unknown media action.';
            }

            if ($errors === []) {
                redirect_to('/admin/media.php?saved=1');
            }
        } catch (Throwable $exception) {
            error_log('Media action failed: ' . $exception->getMessage());
            $errors[] = 'Media action could not be completed.';
        }
    }
}

$assets = [];
if (cms_tables_available()) {
    try {
        $assets = media_manager_assets(['archive' => $archive, 'category' => $category, 'q' => $query]);
    } catch (Throwable $exception) {
        error_log('Media manager load failed: ' . $exception->getMessage());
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
    <p>Search, preview, archive, replace, and inspect usage for uploaded SentinelHunter website images.</p>
</section>

<?php if ($saved): ?>
    <div class="alert alert--success" role="status">Media changes saved.</div>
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

<section class="admin-panel media-toolbar">
    <div class="admin-panel__heading">
        <h2>Library Filters</h2>
        <a class="button button--primary" href="<?= e(site_url('/admin/media_upload.php')) ?>">Upload Image</a>
    </div>
    <form class="admin-form media-filter-form" method="get" action="<?= e(site_url('/admin/media.php')) ?>">
        <div class="admin-form-grid">
            <label>
                <span>Search</span>
                <input type="search" name="q" value="<?= e($query) ?>" placeholder="Filename, title, alt, category, path">
            </label>
            <label>
                <span>Category</span>
                <select name="category">
                    <option value="">All categories</option>
                    <?php foreach (media_allowed_categories() as $categoryOption): ?>
                        <option value="<?= e($categoryOption) ?>" <?= $category === $categoryOption ? 'selected' : '' ?>><?= e($categoryOption) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Status</span>
                <select name="archive">
                    <option value="active" <?= $archive === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="archived" <?= $archive === 'archived' ? 'selected' : '' ?>>Archived</option>
                    <option value="all" <?= $archive === 'all' ? 'selected' : '' ?>>All</option>
                </select>
            </label>
        </div>
        <div class="admin-actions">
            <button class="button button--ghost" type="submit">Apply Filters</button>
            <a class="button button--ghost" href="<?= e(site_url('/admin/media.php')) ?>">Reset</a>
        </div>
    </form>
</section>

<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2>Uploaded Media</h2>
        <span><?= e((string)count($assets)) ?> result(s)</span>
    </div>
    <?php if ($assets === []): ?>
        <p>No media assets match the current filters.</p>
    <?php else: ?>
        <div class="media-manager-grid">
            <?php foreach ($assets as $asset): ?>
                <?php
                $asset = media_manager_safe_asset($asset);
                if ($asset === null) {
                    continue;
                }
                $usage = media_manager_find_usage((string)$asset['file_path']);
                $isArchived = (int)($asset['is_archived'] ?? 0) === 1;
                ?>
                <article class="media-card<?= $isArchived ? ' media-card--archived' : '' ?>">
                    <div class="media-card__preview">
                        <img src="<?= e(asset_url((string)$asset['file_path'])) ?>" alt="<?= e((string)($asset['alt_text'] ?: $asset['title'] ?: 'Uploaded image')) ?>">
                        <?= $isArchived ? '<span class="badge">Archived</span>' : '' ?>
                    </div>
                    <div class="media-card__body">
                        <h3><?= e((string)($asset['title'] ?: $asset['original_name'])) ?></h3>
                        <p><code><?= e((string)$asset['file_path']) ?></code></p>
                        <dl class="media-meta-list">
                            <div><dt>Category</dt><dd><?= e((string)$asset['category']) ?></dd></div>
                            <div><dt>MIME</dt><dd><?= e((string)$asset['mime_type']) ?></dd></div>
                            <div><dt>Size</dt><dd><?= e(media_manager_format_size((int)$asset['file_size'])) ?></dd></div>
                            <div><dt>Created</dt><dd><?= e((string)$asset['created_at']) ?></dd></div>
                            <div><dt>Usage</dt><dd><?= e((string)count($usage)) ?> reference(s)</dd></div>
                        </dl>
                        <?php if ((string)($asset['alt_text'] ?? '') !== ''): ?>
                            <p class="form-note"><?= e((string)$asset['alt_text']) ?></p>
                        <?php endif; ?>
                        <?php if (!$isArchived && $usage !== []): ?>
                            <p class="form-note">Archive warning: this image is still referenced in <?= e((string)count($usage)) ?> place(s).</p>
                        <?php endif; ?>
                    </div>
                    <div class="media-card__actions">
                        <button class="button button--ghost" type="button" data-copy-text="<?= e((string)$asset['file_path']) ?>">Copy Path</button>
                        <a class="button button--ghost" href="<?= e(site_url('/admin/media-edit.php?id=' . (int)$asset['id'])) ?>">Edit</a>
                        <a class="button button--ghost" href="<?= e(site_url('/admin/media-usage.php?id=' . (int)$asset['id'])) ?>">Usage</a>
                        <a class="button button--ghost" href="<?= e(site_url('/admin/media-replace.php?id=' . (int)$asset['id'])) ?>">Replace</a>
                        <form method="post" action="<?= e(site_url('/admin/media.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="asset_id" value="<?= e((string)$asset['id']) ?>">
                            <input type="hidden" name="action" value="<?= $isArchived ? 'unarchive' : 'archive' ?>">
                            <?php if (!$isArchived && $usage !== []): ?>
                                <label class="checkbox-row media-confirm-row">
                                    <input type="checkbox" name="confirm_archive" value="1">
                                    <span>Confirm archive while still used</span>
                                </label>
                            <?php endif; ?>
                            <button class="button button--ghost" type="submit"><?= $isArchived ? 'Unarchive' : 'Archive' ?></button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php
render_admin_footer();
