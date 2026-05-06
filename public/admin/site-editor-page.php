<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/site_editor.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$slug = cms_normalize_page_slug((string)($_GET['page'] ?? $_POST['page'] ?? ''));
$errors = [];
$saved = (string)($_GET['saved'] ?? '') === '1';

if (!cms_tables_available()) {
    $page = null;
    $sections = [];
    $errors[] = 'CMS tables are missing. Import database/phase_cms1_schema.sql first.';
} else {
    $page = $slug !== '' ? site_editor_admin_page_by_slug($slug) : null;
    if ($page === null) {
        http_response_code(404);
        $errors[] = 'Editable page was not found.';
        $sections = [];
    } else {
        $sections = site_editor_admin_sections_for_page((int)$page['id']);
    }
}

if (is_post_request() && $page !== null) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        try {
            $action = (string)($_POST['action'] ?? 'page');
            if ($action === 'page') {
                $errors = array_merge($errors, site_editor_update_page((int)$page['id'], $_POST, (int)$admin['id']));
            } elseif ($action === 'section_list') {
                $sectionId = (int)($_POST['section_id'] ?? 0);
                $errors = array_merge($errors, site_editor_update_section_list_item($sectionId, $_POST, (int)$admin['id']));
            }

            if ($errors === []) {
                redirect_to('/admin/site-editor-page.php?page=' . urlencode($slug) . '&saved=1');
            }
        } catch (Throwable $exception) {
            error_log('CMS page save failed: ' . $exception->getMessage());
            $errors[] = 'Page changes could not be saved.';
        }
    }

    if ($page !== null) {
        $page = site_editor_admin_page_by_slug($slug);
        $sections = is_array($page) ? site_editor_admin_sections_for_page((int)$page['id']) : [];
    }
}

render_admin_header('Edit Page');
?>
<section class="admin-hero">
    <p class="eyebrow">Website Editor</p>
    <h1><?= e($page['title'] ?? 'Editable Page') ?></h1>
    <p>Edit page metadata and manage the page section list.</p>
</section>

<?php if ($saved): ?>
    <div class="alert alert--success" role="status">Page changes saved.</div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Page editor notice.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($page !== null): ?>
<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2>Page Details</h2>
        <span><?= e($page['slug']) ?></span>
    </div>
    <form class="admin-form" method="post" action="<?= e(site_url('/admin/site-editor-page.php?page=' . urlencode($slug))) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="page">
        <input type="hidden" name="page" value="<?= e($slug) ?>">
        <div class="admin-form-grid">
            <label>
                <span>Title</span>
                <input type="text" name="title" value="<?= e($page['title']) ?>" maxlength="255" required>
            </label>
            <label>
                <span>Meta title</span>
                <input type="text" name="meta_title" value="<?= e((string)($page['meta_title'] ?? '')) ?>" maxlength="255">
            </label>
            <label>
                <span>Sort order</span>
                <input type="number" name="sort_order" value="<?= e((string)$page['sort_order']) ?>" step="1">
            </label>
            <label>
                <span>Status</span>
                <span class="checkbox-row">
                    <input type="checkbox" name="is_published" value="1" <?= (int)$page['is_published'] === 1 ? 'checked' : '' ?>>
                    <span>Published</span>
                </span>
            </label>
        </div>
        <label>
            <span>Meta description</span>
            <textarea name="meta_description" rows="4"><?= e((string)($page['meta_description'] ?? '')) ?></textarea>
        </label>
        <div class="admin-actions">
            <button class="button button--primary" type="submit">Save Page</button>
            <a class="button button--ghost" href="<?= e(site_url('/admin/site-builder.php?page=' . urlencode($slug))) ?>">Open Builder</a>
            <a class="button button--ghost" href="<?= e(site_url('/admin/site-revisions.php?page_slug=' . urlencode($slug))) ?>">Revisions</a>
            <a class="button button--ghost" href="<?= e(site_url('/admin/site-editor.php')) ?>">Back to Pages</a>
        </div>
    </form>
</section>

<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2>Sections</h2>
        <span>Enable, disable, reorder</span>
    </div>
    <?php if ($sections === []): ?>
        <p>No sections are seeded for this page yet.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>Section</th>
                    <th>Type</th>
                    <th>Enabled</th>
                    <th>Sort</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($sections as $section): ?>
                    <tr>
                        <td>
                            <strong><?= e((string)($section['title'] ?? $section['section_key'])) ?></strong><br>
                            <code><?= e($section['section_key']) ?></code>
                        </td>
                        <td><?= e($section['section_type']) ?></td>
                        <td><?= admin_badge((int)$section['is_enabled'] === 1 ? 'enabled' : 'disabled') ?></td>
                        <td><?= e((string)$section['sort_order']) ?></td>
                        <td>
                            <form class="admin-inline-form admin-section-list-form" method="post" action="<?= e(site_url('/admin/site-editor-page.php?page=' . urlencode($slug))) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="section_list">
                                <input type="hidden" name="page" value="<?= e($slug) ?>">
                                <input type="hidden" name="section_id" value="<?= e((string)$section['id']) ?>">
                                <label class="checkbox-row">
                                    <input type="checkbox" name="is_enabled" value="1" <?= (int)$section['is_enabled'] === 1 ? 'checked' : '' ?>>
                                    <span>Enabled</span>
                                </label>
                                <label>
                                    <span class="sr-only">Sort order</span>
                                    <input class="admin-small-input" type="number" name="sort_order" value="<?= e((string)$section['sort_order']) ?>" step="1">
                                </label>
                                <div class="admin-row-actions">
                                    <button class="button button--ghost" type="submit">Save</button>
                                    <a class="button button--ghost" href="<?= e(site_url('/admin/site-editor-section.php?id=' . (int)$section['id'])) ?>">Edit</a>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php
render_admin_footer();
