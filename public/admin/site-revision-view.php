<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/site_revisions.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];
$restored = false;
$revision = cms_get_revision($id);

if ($revision === null) {
    http_response_code(404);
    $errors[] = 'Revision was not found.';
}

if (is_post_request() && $revision !== null) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        $errors = cms_restore_revision((int)$revision['id']);
        if ($errors === []) {
            redirect_to('/admin/site-revisions.php?restored=1');
        }
    }
}

$snapshot = [];
if ($revision !== null) {
    $decoded = json_decode((string)$revision['snapshot_json'], true);
    $snapshot = is_array($decoded) ? $decoded : [];
}
$restoreSupported = $revision !== null && in_array((string)$revision['entity_type'], ['section', 'page', 'page_order', 'theme_group'], true);

render_admin_header('Revision Detail');
?>
<section class="admin-hero builder-hero">
    <div>
        <p class="eyebrow">Revision Detail</p>
        <h1>Revision <?= e((string)$id) ?></h1>
        <p>Inspect the stored CMS snapshot and restore supported page, section, ordering, or theme snapshots.</p>
    </div>
    <div class="admin-actions">
        <a class="button button--ghost" href="<?= e(site_url('/admin/site-revisions.php')) ?>">Back to Revisions</a>
    </div>
</section>

<?php if ($restored): ?>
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

<?php if ($revision !== null): ?>
<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2>Metadata</h2>
        <span><?= e((string)$revision['entity_type']) ?></span>
    </div>
    <div class="admin-detail-grid">
        <div><span>ID</span><strong><?= e((string)$revision['id']) ?></strong></div>
        <div><span>Entity type</span><strong><?= e((string)$revision['entity_type']) ?></strong></div>
        <div><span>Entity ID</span><strong><?= e((string)($revision['entity_id'] ?? '')) ?></strong></div>
        <div><span>Entity key</span><strong><?= e((string)($revision['entity_key'] ?? '')) ?></strong></div>
        <div><span>Page slug</span><strong><?= e((string)($revision['page_slug'] ?? '')) ?></strong></div>
        <div><span>Action</span><strong><?= e((string)$revision['action_type']) ?></strong></div>
        <div><span>Label</span><strong><?= e((string)($revision['revision_label'] ?? '')) ?></strong></div>
        <div><span>Created by admin</span><strong><?= e((string)($revision['created_by_admin_id'] ?? '')) ?></strong></div>
        <div><span>Created</span><strong><?= e((string)$revision['created_at']) ?></strong></div>
    </div>
</section>

<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2>Snapshot Summary</h2>
        <span><?= $restoreSupported ? 'Restore supported' : 'Read only' ?></span>
    </div>
    <div class="admin-note-grid">
        <article>
            <h3>Top-level keys</h3>
            <p><?= e(implode(', ', array_slice(array_keys($snapshot), 0, 12))) ?></p>
        </article>
        <article>
            <h3>Entity</h3>
            <p><?= e((string)$revision['entity_type']) ?> <?= e((string)($revision['entity_key'] ?? '')) ?></p>
        </article>
        <article>
            <h3>Restore</h3>
            <p><?= $restoreSupported ? 'This snapshot can be restored with CSRF-protected POST.' : 'This revision type is read-only.' ?></p>
        </article>
    </div>
    <?php if ($restoreSupported): ?>
        <form class="admin-inline-form" method="post" action="<?= e(site_url('/admin/site-revision-view.php?id=' . (int)$revision['id'])) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string)$revision['id']) ?>">
            <button class="button button--primary" type="submit">Restore Revision</button>
        </form>
    <?php endif; ?>
</section>

<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2>Snapshot JSON</h2>
        <span>Escaped</span>
    </div>
    <pre class="admin-pre"><?= e((string)$revision['snapshot_json']) ?></pre>
</section>
<?php endif; ?>
<?php
render_admin_footer();
