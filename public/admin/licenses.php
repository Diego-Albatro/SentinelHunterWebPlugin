<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$search = trim((string)($_GET['q'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$planId = (int)($_GET['plan_id'] ?? 0);
$errors = [];
$licenses = [];
$plans = [];

try {
    $licenses = admin_licenses_list($search, $status, $planId);
    $plans = admin_license_plan_options();
} catch (Throwable $exception) {
    error_log('Admin licenses list failed: ' . $exception->getMessage());
    $errors[] = 'Licenses are temporarily unavailable.';
}

render_admin_header('Licenses');
?>
<section class="admin-hero admin-page-head">
    <div>
        <p class="eyebrow">Licenses</p>
        <h1>License Management</h1>
        <p>Admin-side license records only. Public activation and verification API endpoints are not part of this phase.</p>
    </div>
    <a class="button button--primary" href="<?= e(site_url('/admin/license_create.php')) ?>">Create License</a>
</section>

<section class="admin-panel">
    <form class="admin-filter-form" method="get" action="<?= e(site_url('/admin/licenses.php')) ?>">
        <label>
            <span>Search</span>
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Prefix, customer email, or plan">
        </label>
        <label>
            <span>Status</span>
            <select name="status">
                <option value="">Any status</option>
                <?php foreach (admin_license_statuses() as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            <span>Plan</span>
            <select name="plan_id">
                <option value="0">Any plan</option>
                <?php foreach ($plans as $plan): ?>
                    <option value="<?= e((string)$plan['id']) ?>" <?= $planId === (int)$plan['id'] ? 'selected' : '' ?>>
                        <?= e($plan['name'] . ' (' . $plan['code'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="button button--secondary" type="submit">Filter</button>
        <a class="button button--ghost" href="<?= e(site_url('/admin/licenses.php')) ?>">Clear</a>
    </form>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<?php
render_admin_table('Licenses', ['ID', 'Prefix', 'Customer', 'Plan', 'Status', 'Devices', 'Expires', 'Created', 'Action'], $licenses, static function (array $row): string {
    $customer = $row['user_email'] ?? ($row['order_customer_email'] ?? null);
    $plan = trim((string)($row['plan_name'] ?? '')) !== ''
        ? (string)$row['plan_name'] . ' (' . (string)($row['plan_code'] ?? '') . ')'
        : 'Manual';

    return '<tr>'
        . '<td>' . e($row['id'] ?? '') . '</td>'
        . '<td>' . e(mask_license_key_prefix($row['license_key_prefix'] ?? '')) . '</td>'
        . '<td>' . e(admin_nullable($customer)) . '</td>'
        . '<td>' . e($plan) . '</td>'
        . '<td>' . admin_badge((string)($row['status'] ?? '')) . '</td>'
        . '<td>' . e((string)($row['activation_count'] ?? '0')) . '/' . e((string)($row['device_limit'] ?? '1')) . '</td>'
        . '<td>' . e(admin_nullable($row['expires_at'] ?? null)) . '</td>'
        . '<td>' . e($row['created_at'] ?? '') . '</td>'
        . '<td><a class="button button--ghost button--small" href="' . e(site_url('/admin/license_view.php?id=' . (int)$row['id'])) . '">View</a></td>'
        . '</tr>';
}, 'Admin only');
?>
<?php
render_admin_footer();
