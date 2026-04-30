<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];
$success = '';
$activation = null;

if ($id <= 0) {
    http_response_code(404);
    $errors[] = 'Activation was not found.';
}

if ($id > 0 && is_post_request()) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        $action = trim((string)($_POST['action'] ?? ''));
        $errors = admin_update_activation_status($id, $action, (int)$admin['id']);
        if ($errors === []) {
            $success = $action === 'reset' ? 'Device activation reset.' : 'Device activation deactivated.';
        }
    }
}

if ($id > 0) {
    try {
        $activation = admin_license_activation_by_id($id);
        if ($activation === null) {
            http_response_code(404);
            $errors[] = 'Activation was not found.';
        }
    } catch (Throwable $exception) {
        error_log('Admin license activation detail failed: ' . $exception->getMessage());
        $errors[] = 'Activation detail is temporarily unavailable.';
    }
}

render_admin_header('License Activation');
?>
<section class="admin-hero">
    <p class="eyebrow">Device activation</p>
    <h1>Activation <?= e((string)$id) ?></h1>
    <p>Reset or deactivate a stored device binding without deleting the activation row or exposing raw hardware IDs.</p>
</section>

<?php if ($success !== ''): ?>
    <div class="alert alert--success" role="status"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Activation needs attention.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($activation !== null): ?>
    <section class="admin-panel">
        <div class="admin-detail-grid">
            <div><span>ID</span><strong><?= e($activation['id']) ?></strong></div>
            <div><span>License</span><strong><a href="<?= e(site_url('/admin/license_view.php?id=' . (int)$activation['license_id'])) ?>"><?= e(mask_license_key_prefix($activation['license_key_prefix'] ?? '')) ?></a></strong></div>
            <div><span>License status</span><strong><?= admin_badge((string)$activation['license_status']) ?></strong></div>
            <div><span>Device hash</span><strong><?= e(admin_mask_device_hash($activation['device_fingerprint_hash'] ?? '')) ?></strong></div>
            <div><span>Device label</span><strong><?= e(admin_nullable($activation['device_label'] ?? null)) ?></strong></div>
            <div><span>Status</span><strong><?= admin_badge((string)$activation['status']) ?></strong></div>
            <div><span>Activated</span><strong><?= e(admin_nullable($activation['activated_at'] ?? null)) ?></strong></div>
            <div><span>Last seen</span><strong><?= e(admin_nullable($activation['last_seen_at'] ?? null)) ?></strong></div>
            <div><span>Reset at</span><strong><?= e(admin_nullable($activation['reset_at'] ?? null)) ?></strong></div>
            <div><span>Deactivated at</span><strong><?= e(admin_nullable($activation['deactivated_at'] ?? null)) ?></strong></div>
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-panel__heading">
            <h2>Device Action</h2>
            <span>No delete</span>
        </div>
        <form class="admin-actions" method="post" action="<?= e(site_url('/admin/license_activation_view.php?id=' . $id)) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string)$id) ?>">
            <button class="button button--secondary" type="submit" name="action" value="reset">Reset Device</button>
            <button class="button button--ghost" type="submit" name="action" value="deactivated">Deactivate Device</button>
            <a class="button button--ghost" href="<?= e(site_url('/admin/license_view.php?id=' . (int)$activation['license_id'])) ?>">Back to License</a>
        </form>
    </section>
<?php endif; ?>
<?php
render_admin_footer();
