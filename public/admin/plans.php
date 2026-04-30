<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$errors = [];
$success = (string)($_GET['saved'] ?? '') === '1' ? 'Plan saved.' : '';

if (is_post_request()) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } elseif ((string)($_POST['action'] ?? '') === 'set_active') {
        $planId = (int)($_POST['id'] ?? 0);
        $isActive = (int)($_POST['is_active'] ?? 0);

        if ($planId <= 0 || !in_array($isActive, [0, 1], true)) {
            $errors[] = 'Plan status request is invalid.';
        } else {
            try {
                admin_set_plan_active($planId, $isActive, (int)$admin['id']);
                redirect_to('/admin/plans.php?saved=1');
            } catch (Throwable $exception) {
                error_log('Admin plan status update failed: ' . $exception->getMessage());
                $errors[] = 'Plan status could not be updated.';
            }
        }
    }
}

$plans = [];
try {
    $plans = admin_plans_all();
} catch (Throwable $exception) {
    error_log('Admin plans list failed: ' . $exception->getMessage());
    $errors[] = 'Plans are temporarily unavailable.';
}

render_admin_header('Plans');
?>
<section class="admin-hero admin-page-head">
    <div>
        <p class="eyebrow">Plans</p>
        <h1>Plan Management</h1>
        <p>Create, edit, activate, and deactivate public plan records. Payment and license generation are not part of this phase.</p>
    </div>
    <a class="button button--primary" href="<?= e(site_url('/admin/plan_edit.php')) ?>">Create Plan</a>
</section>

<?php if ($success !== ''): ?>
    <div class="alert alert--success" role="status"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Plans need attention.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php
render_admin_table('Plans', ['Code', 'Name', 'Price', 'Billing', 'Limits', 'Status', 'Sort', 'Actions'], $plans, static function (array $row): string {
    $isActive = (int)($row['is_active'] ?? 0) === 1;
    $nextStatus = $isActive ? 0 : 1;
    $statusLabel = $isActive ? 'Deactivate' : 'Activate';

    return '<tr>'
        . '<td><strong>' . e($row['code'] ?? '') . '</strong></td>'
        . '<td>' . e($row['name'] ?? '') . '</td>'
        . '<td>' . e(admin_money($row['price_min_usd'] ?? null, $row['price_max_usd'] ?? null)) . '</td>'
        . '<td>' . e($row['billing_type'] ?? '') . '</td>'
        . '<td>Targets: ' . e(admin_nullable($row['target_limit'] ?? null, 'Any')) . '<br>Devices: ' . e(admin_nullable($row['device_limit'] ?? null)) . '</td>'
        . '<td>' . admin_badge($isActive ? 'active' : 'inactive') . '</td>'
        . '<td>' . e($row['sort_order'] ?? '0') . '</td>'
        . '<td class="admin-row-actions">'
            . '<a class="button button--ghost button--small" href="' . e(site_url('/admin/plan_edit.php?id=' . (int)$row['id'])) . '">Edit</a>'
            . '<form class="admin-inline-form" method="post" action="' . e(site_url('/admin/plans.php')) . '">'
                . csrf_field()
                . '<input type="hidden" name="action" value="set_active">'
                . '<input type="hidden" name="id" value="' . e($row['id'] ?? '') . '">'
                . '<input type="hidden" name="is_active" value="' . e((string)$nextStatus) . '">'
                . '<button class="button button--ghost button--small" type="submit">' . e($statusLabel) . '</button>'
            . '</form>'
        . '</td>'
        . '</tr>';
}, 'CRUD');
?>
<?php
render_admin_footer();
