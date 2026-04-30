<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];
$success = (string)($_GET['created'] ?? '') === '1' ? 'License created.' : '';
$license = null;
$activations = [];
$oneTimeKey = null;

if (isset($_SESSION['_created_license_once']) && is_array($_SESSION['_created_license_once'])) {
    $flash = $_SESSION['_created_license_once'];
    if ((int)($flash['id'] ?? 0) === $id && isset($flash['license_key']) && is_string($flash['license_key'])) {
        $oneTimeKey = $flash['license_key'];
    }
    unset($_SESSION['_created_license_once']);
}

if ($id <= 0) {
    http_response_code(404);
    $errors[] = 'License was not found.';
}

if ($id > 0 && is_post_request()) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        [$validationErrors, $data] = admin_validate_license_update($_POST);
        $errors = array_merge($errors, $validationErrors);

        if ($errors === []) {
            try {
                $errors = admin_update_license($id, $data, (int)$admin['id']);
                if ($errors === []) {
                    $success = 'License updated.';
                }
            } catch (Throwable $exception) {
                error_log('Admin license update failed: ' . $exception->getMessage());
                $errors[] = 'License could not be updated.';
            }
        }
    }
}

if ($id > 0) {
    try {
        $license = admin_license_by_id($id);
        if ($license === null) {
            http_response_code(404);
            $errors[] = 'License was not found.';
        } else {
            $activations = admin_license_activations($id);
        }
    } catch (Throwable $exception) {
        error_log('Admin license detail failed: ' . $exception->getMessage());
        $errors[] = 'License detail is temporarily unavailable.';
    }
}

render_admin_header('License Detail');
?>
<section class="admin-hero">
    <p class="eyebrow">License detail</p>
    <h1>License <?= e((string)$id) ?></h1>
    <p>Admin-side license metadata and device activation controls. Public license API endpoints are intentionally absent.</p>
</section>

<?php if ($oneTimeKey !== null): ?>
    <div class="alert alert--success license-once" role="status">
        <strong>Generated license key. Save it now; it will not be shown again.</strong>
        <code><?= e($oneTimeKey) ?></code>
    </div>
<?php elseif ($success !== ''): ?>
    <div class="alert alert--success" role="status"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>License needs attention.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($license !== null): ?>
    <section class="admin-panel">
        <div class="admin-detail-grid">
            <div><span>ID</span><strong><?= e($license['id']) ?></strong></div>
            <div><span>Prefix</span><strong><?= e(mask_license_key_prefix($license['license_key_prefix'] ?? '')) ?></strong></div>
            <div><span>Status</span><strong><?= admin_badge((string)$license['status']) ?></strong></div>
            <div><span>Customer</span><strong>
                <?php if (!empty($license['user_id'])): ?>
                    <a href="<?= e(site_url('/admin/customer_view.php?id=' . (int)$license['user_id'])) ?>"><?= e(admin_nullable($license['user_email'] ?? null)) ?></a>
                <?php else: ?>
                    <?= e(admin_nullable($license['order_customer_email'] ?? null)) ?>
                <?php endif; ?>
            </strong></div>
            <div><span>Order</span><strong>
                <?php if (!empty($license['order_id'])): ?>
                    <a href="<?= e(site_url('/admin/order_view.php?id=' . (int)$license['order_id'])) ?>">Order <?= e($license['order_id']) ?></a>
                <?php else: ?>
                    <?= e('None') ?>
                <?php endif; ?>
            </strong></div>
            <div><span>Plan</span><strong>
                <?php if (!empty($license['plan_id'])): ?>
                    <a href="<?= e(site_url('/admin/plan_edit.php?id=' . (int)$license['plan_id'])) ?>"><?= e(admin_nullable($license['plan_name'] ?? null, 'Plan')) ?></a>
                <?php else: ?>
                    <?= e('Manual') ?>
                <?php endif; ?>
            </strong></div>
            <div><span>Devices</span><strong><?= e((string)$license['activation_count']) ?>/<?= e((string)$license['device_limit']) ?></strong></div>
            <div><span>Expires</span><strong><?= e(admin_nullable($license['expires_at'] ?? null)) ?></strong></div>
            <div><span>Created</span><strong><?= e($license['created_at']) ?></strong></div>
            <div><span>Updated</span><strong><?= e($license['updated_at']) ?></strong></div>
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-panel__heading">
            <h2>License Status</h2>
            <span>Limited action</span>
        </div>
        <form class="admin-form" method="post" action="<?= e(site_url('/admin/license_view.php?id=' . $id)) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string)$id) ?>">
            <div class="admin-form-grid">
                <label>
                    <span>Status</span>
                    <select name="status">
                        <?php foreach (admin_license_statuses() as $option): ?>
                            <option value="<?= e($option) ?>" <?= (string)$license['status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span>Device limit</span>
                    <input type="number" name="device_limit" value="<?= e((string)$license['device_limit']) ?>" min="1" step="1" required>
                </label>
                <label>
                    <span>Expires at</span>
                    <input type="date" name="expires_at" value="<?= e(admin_license_date_for_input($license['expires_at'] ?? null)) ?>">
                </label>
            </div>
            <div class="admin-actions">
                <button class="button button--primary" type="submit">Update License</button>
                <a class="button button--ghost" href="<?= e(site_url('/admin/licenses.php')) ?>">Back to Licenses</a>
            </div>
        </form>
    </section>

    <?php
    render_admin_table('Device Activations', ['ID', 'Device Hash', 'Label', 'Status', 'Activated', 'Last Seen', 'Reset', 'Deactivated', 'Action'], $activations, static function (array $row): string {
        return '<tr>'
            . '<td>' . e($row['id'] ?? '') . '</td>'
            . '<td>' . e(admin_mask_device_hash($row['device_fingerprint_hash'] ?? '')) . '</td>'
            . '<td>' . e(admin_nullable($row['device_label'] ?? null)) . '</td>'
            . '<td>' . admin_badge((string)($row['status'] ?? '')) . '</td>'
            . '<td>' . e(admin_nullable($row['activated_at'] ?? null)) . '</td>'
            . '<td>' . e(admin_nullable($row['last_seen_at'] ?? null)) . '</td>'
            . '<td>' . e(admin_nullable($row['reset_at'] ?? null)) . '</td>'
            . '<td>' . e(admin_nullable($row['deactivated_at'] ?? null)) . '</td>'
            . '<td><a class="button button--ghost button--small" href="' . e(site_url('/admin/license_activation_view.php?id=' . (int)$row['id'])) . '">View</a></td>'
            . '</tr>';
    }, 'Device reset');
    ?>
<?php endif; ?>
<?php
render_admin_footer();
