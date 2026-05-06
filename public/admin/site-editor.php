<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/site_editor.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$errors = [];
$saved = (string)($_GET['saved'] ?? '') === '1';

if (is_post_request()) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } elseif (!cms_tables_available()) {
        $errors[] = 'CMS tables are missing. Import database/phase_cms1_schema.sql first.';
    } else {
        try {
            site_editor_update_theme_settings($_POST, (int)$admin['id']);
            redirect_to('/admin/site-editor.php?saved=1');
        } catch (Throwable $exception) {
            error_log('CMS theme update failed: ' . $exception->getMessage());
            $errors[] = 'Theme settings could not be saved.';
        }
    }
}

$pages = [];
$settings = site_editor_default_theme_settings(site_theme());
if (cms_tables_available()) {
    try {
        $pages = site_editor_admin_pages();
        $settings = array_merge($settings, site_editor_theme_settings());
    } catch (Throwable $exception) {
        error_log('CMS editor load failed: ' . $exception->getMessage());
        $errors[] = 'Website editor records are temporarily unavailable.';
    }
} else {
    $errors[] = 'CMS tables are missing. Import database/phase_cms1_schema.sql, then run scripts/cms1_seed_content.php.';
}

render_admin_header('Website Editor');
?>
<section class="admin-hero">
    <p class="eyebrow">CMS-1</p>
    <h1>Website Editor</h1>
    <p>Edit public page content, sections, buttons, and theme setting records without changing PHP files.</p>
</section>

<?php if ($saved): ?>
    <div class="alert alert--success" role="status">Website editor settings saved.</div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Website editor notice.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2>Editable Pages</h2>
        <span>DB content with PHP fallback</span>
    </div>
    <?php if ($pages === []): ?>
        <p>No editable pages are seeded yet.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>Title</th>
                    <th>Slug</th>
                    <th>Status</th>
                    <th>Sort</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pages as $page): ?>
                    <tr>
                        <td><?= e($page['title']) ?></td>
                        <td><code><?= e($page['slug']) ?></code></td>
                        <td><?= admin_badge((int)$page['is_published'] === 1 ? 'published' : 'draft') ?></td>
                        <td><?= e((string)$page['sort_order']) ?></td>
                        <td>
                            <div class="admin-row-actions">
                                <a class="button button--ghost" href="<?= e(site_url('/admin/site-builder.php?page=' . urlencode((string)$page['slug']))) ?>">Build</a>
                                <a class="button button--ghost" href="<?= e(site_url('/admin/site-editor-page.php?page=' . urlencode((string)$page['slug']))) ?>">Settings</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2>Theme Setting Records</h2>
        <span>Foundation</span>
    </div>
    <form class="admin-form" method="post" action="<?= e(site_url('/admin/site-editor.php')) ?>">
        <?= csrf_field() ?>
        <div class="admin-form-grid">
            <?php foreach (site_editor_default_theme_settings(site_theme()) as $key => $defaultValue): ?>
                <label>
                    <span><?= e(str_replace('_', ' ', ucwords($key, '_'))) ?></span>
                    <input type="text" name="<?= e($key) ?>" value="<?= e((string)($settings[$key] ?? $defaultValue)) ?>">
                </label>
            <?php endforeach; ?>
        </div>
        <p class="form-note">Theme records are stored for CMS editing. The current public CSS remains the dark red SentinelHunter design.</p>
        <div class="admin-actions">
            <button class="button button--primary" type="submit">Save Theme Settings</button>
        </div>
    </form>
</section>
<?php
render_admin_footer();
