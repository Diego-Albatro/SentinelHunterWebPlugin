<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/site_editor.php';
require_once __DIR__ . '/../../app/site_builder.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$slug = cms_normalize_page_slug((string)($_GET['page'] ?? $_POST['page'] ?? 'home'));
$errors = [];
$saved = (string)($_GET['saved'] ?? '') === '1';
$page = cms_tables_available() ? site_editor_admin_page_by_slug($slug) : null;

if (!cms_tables_available()) {
    $errors[] = 'CMS tables are missing. Import database/phase_cms1_schema.sql first.';
} elseif ($page === null) {
    http_response_code(404);
    $errors[] = 'Editable page was not found.';
}

if (is_post_request() && $page !== null) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        try {
            if ($action === 'reorder') {
                $order = $_POST['section_order'] ?? [];
                $errors = array_merge($errors, site_builder_reorder_sections((int)$page['id'], is_array($order) ? $order : [], (int)$admin['id']));
            } elseif ($action === 'add_section') {
                $newId = site_builder_add_section((int)$page['id'], (string)($_POST['template'] ?? ''), (int)$admin['id']);
                redirect_to('/admin/site-editor-section.php?id=' . $newId);
            } elseif ($action === 'duplicate_section') {
                $newId = site_builder_duplicate_section((int)($_POST['section_id'] ?? 0), (int)$admin['id']);
                redirect_to('/admin/site-editor-section.php?id=' . $newId);
            } elseif ($action === 'toggle_section') {
                site_builder_toggle_section((int)($_POST['section_id'] ?? 0), (string)($_POST['enabled'] ?? '0') === '1', (int)$admin['id']);
            } else {
                $errors[] = 'Unknown builder action.';
            }

            if ($errors === []) {
                redirect_to('/admin/site-builder.php?page=' . urlencode($slug) . '&saved=1');
            }
        } catch (Throwable $exception) {
            error_log('CMS builder action failed: ' . $exception->getMessage());
            $errors[] = 'Builder action could not be completed.';
        }
    }
}

$sections = $page !== null ? site_editor_admin_sections_for_page((int)$page['id']) : [];
$templates = site_builder_templates();
$publicUrl = site_builder_public_slug($slug);

render_admin_header('Site Builder');
?>
<section class="admin-hero">
    <p class="eyebrow">Visual Builder</p>
    <h1><?= e($page['title'] ?? 'Site Builder') ?></h1>
    <p>Drag, reorder, add, duplicate, disable, and edit public page sections using raw PHP and MySQL records.</p>
</section>

<?php if ($saved): ?>
    <div class="alert alert--success" role="status">Builder changes saved.</div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Builder notice.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($page !== null): ?>
<section class="admin-panel builder-toolbar">
    <div>
        <h2><?= e($page['title']) ?></h2>
        <p><code><?= e($page['slug']) ?></code> / <?= admin_badge((int)$page['is_published'] === 1 ? 'published' : 'draft') ?></p>
    </div>
    <div class="admin-actions">
        <a class="button button--ghost" href="<?= e(site_url('/admin/site-editor-page.php?page=' . urlencode($slug))) ?>">Page Settings</a>
        <a class="button button--ghost" href="<?= e(site_url($publicUrl)) ?>" target="_blank" rel="noopener">Preview Public Page</a>
    </div>
</section>

<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2>Add Section</h2>
        <span>Templates</span>
    </div>
    <form class="admin-form builder-add-form" method="post" action="<?= e(site_url('/admin/site-builder.php?page=' . urlencode($slug))) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_section">
        <label>
            <span>Template</span>
            <select name="template" required>
                <?php foreach ($templates as $templateKey => $template): ?>
                    <option value="<?= e($templateKey) ?>"><?= e($template['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="button button--primary" type="submit">Add Section</button>
    </form>
</section>

<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2>Page Sections</h2>
        <span>Drag to reorder</span>
    </div>
    <?php if ($sections === []): ?>
        <p>No sections exist for this page yet.</p>
    <?php else: ?>
        <form method="post" action="<?= e(site_url('/admin/site-builder.php?page=' . urlencode($slug))) ?>" data-builder-order-form>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reorder">
            <div class="builder-section-list" data-builder-list>
                <?php foreach ($sections as $index => $section): ?>
                    <article class="builder-section-card" draggable="true" data-builder-item>
                        <input type="hidden" name="section_order[]" value="<?= e((string)$section['id']) ?>">
                        <div class="builder-drag-handle" aria-hidden="true">::</div>
                        <div class="builder-section-card__main">
                            <div>
                                <h3><?= e((string)($section['title'] ?? $section['section_key'])) ?></h3>
                                <p><code><?= e($section['section_key']) ?></code> / <?= e(site_builder_section_type_label((string)$section['section_type'])) ?></p>
                            </div>
                            <div class="builder-section-card__meta">
                                <?= admin_badge((int)$section['is_enabled'] === 1 ? 'enabled' : 'disabled') ?>
                                <span>Sort <?= e((string)$section['sort_order']) ?></span>
                            </div>
                        </div>
                        <div class="builder-section-card__actions">
                            <button class="button button--ghost" type="button" data-builder-move="up" <?= $index === 0 ? 'disabled' : '' ?>>Up</button>
                            <button class="button button--ghost" type="button" data-builder-move="down" <?= $index === count($sections) - 1 ? 'disabled' : '' ?>>Down</button>
                            <a class="button button--ghost" href="<?= e(site_url('/admin/site-editor-section.php?id=' . (int)$section['id'])) ?>">Edit</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="admin-actions">
                <button class="button button--primary" type="submit">Save Order</button>
            </div>
        </form>

        <div class="builder-action-grid" aria-label="Section actions">
            <?php foreach ($sections as $section): ?>
                <div class="builder-action-row">
                    <span><?= e((string)($section['title'] ?? $section['section_key'])) ?></span>
                    <form method="post" action="<?= e(site_url('/admin/site-builder.php?page=' . urlencode($slug))) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="duplicate_section">
                        <input type="hidden" name="section_id" value="<?= e((string)$section['id']) ?>">
                        <button class="button button--ghost" type="submit">Duplicate</button>
                    </form>
                    <form method="post" action="<?= e(site_url('/admin/site-builder.php?page=' . urlencode($slug))) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_section">
                        <input type="hidden" name="section_id" value="<?= e((string)$section['id']) ?>">
                        <input type="hidden" name="enabled" value="<?= (int)$section['is_enabled'] === 1 ? '0' : '1' ?>">
                        <button class="button button--ghost" type="submit"><?= (int)$section['is_enabled'] === 1 ? 'Disable' : 'Enable' ?></button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php
render_admin_footer();
