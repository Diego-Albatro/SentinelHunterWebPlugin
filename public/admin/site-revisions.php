<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/site_revisions.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$filters = [
    'entity_type' => (string)($_GET['entity_type'] ?? ''),
    'page_slug' => (string)($_GET['page_slug'] ?? ''),
    'action_type' => (string)($_GET['action_type'] ?? ''),
];
$errors = [];

if (!cms_revisions_available()) {
    $revisions = [];
    $errors[] = 'Revision table is missing. Import database/phase_cms5_schema.sql first.';
} else {
    $revisions = cms_get_revisions($filters);
}

render_admin_header('Site Revisions');
?>
<section class="admin-hero builder-hero">
    <div>
        <p class="eyebrow">Revision History</p>
        <h1>Website Revisions</h1>
        <p>Review snapshots for pages, sections, theme settings, and builder ordering changes.</p>
    </div>
    <div class="admin-actions">
        <a class="button button--ghost" href="<?= e(site_url('/admin/site-builder.php?page=home')) ?>">Site Builder</a>
        <a class="button button--ghost" href="<?= e(site_url('/admin/theme-builder.php')) ?>">Theme Builder</a>
    </div>
</section>

<?php if ((string)($_GET['restored'] ?? '') === '1'): ?>
    <div class="alert alert--success" role="status">Revision restored.</div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Revision notice.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2>Filters</h2>
        <span>Recent 100 revisions</span>
    </div>
    <form class="admin-filter-form" method="get" action="<?= e(site_url('/admin/site-revisions.php')) ?>">
        <label>
            <span>Entity type</span>
            <select name="entity_type">
                <option value="">All</option>
                <?php foreach (['section', 'page', 'page_order', 'theme_group'] as $type): ?>
                    <option value="<?= e($type) ?>" <?= $filters['entity_type'] === $type ? 'selected' : '' ?>><?= e($type) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            <span>Page slug</span>
            <input type="text" name="page_slug" value="<?= e($filters['page_slug']) ?>" placeholder="home">
        </label>
        <label>
            <span>Action type</span>
            <input type="text" name="action_type" value="<?= e($filters['action_type']) ?>" placeholder="section_update">
        </label>
        <div class="admin-actions">
            <button class="button button--primary" type="submit">Apply Filters</button>
            <a class="button button--ghost" href="<?= e(site_url('/admin/site-revisions.php')) ?>">Clear</a>
        </div>
    </form>
</section>

<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2>Revisions</h2>
        <span>Read only list</span>
    </div>
    <?php if ($revisions === []): ?>
        <p>No revisions found yet.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Entity</th>
                    <th>Page</th>
                    <th>Action</th>
                    <th>Label</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($revisions as $revision): ?>
                    <tr>
                        <td><?= e((string)$revision['id']) ?></td>
                        <td>
                            <strong><?= e((string)$revision['entity_type']) ?></strong><br>
                            <span><?= e(trim((string)($revision['entity_key'] ?? '')) !== '' ? (string)$revision['entity_key'] : ('#' . (string)($revision['entity_id'] ?? ''))) ?></span>
                        </td>
                        <td><?= e((string)($revision['page_slug'] ?? '')) ?></td>
                        <td><?= e((string)$revision['action_type']) ?></td>
                        <td><?= e((string)($revision['revision_label'] ?? '')) ?></td>
                        <td><?= e((string)$revision['created_at']) ?></td>
                        <td><a class="button button--ghost" href="<?= e(site_url('/admin/site-revision-view.php?id=' . (int)$revision['id'])) ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
render_admin_footer();
