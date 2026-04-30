<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$dashboardError = '';
$data = [
    'counts' => [],
    'pilot_requests' => [],
    'orders' => [],
    'licenses' => [],
    'contact_messages' => [],
    'audit_logs' => [],
];

try {
    $data = admin_dashboard_data();
} catch (Throwable $exception) {
    error_log('Admin dashboard load failed: ' . $exception->getMessage());
    $dashboardError = 'Dashboard data is temporarily unavailable.';
}

render_admin_header('Dashboard');
?>
<section class="admin-hero">
    <p class="eyebrow">Dashboard shell</p>
    <h1>Welcome, <?= e((string)$admin['full_name']) ?>.</h1>
    <p><?= e((string)$admin['email']) ?> | Role: <?= e((string)$admin['role']) ?></p>
</section>

<?php if ($dashboardError !== ''): ?>
    <div class="alert alert--error" role="alert"><?= e($dashboardError) ?></div>
<?php endif; ?>

<section class="admin-summary-grid" aria-label="Admin summary counts">
    <?php
    $cards = [
        'Customers' => $data['counts']['customers'] ?? 0,
        'Pilot Requests' => $data['counts']['pilot_requests'] ?? 0,
        'Orders' => $data['counts']['orders'] ?? 0,
        'Licenses' => $data['counts']['licenses'] ?? 0,
        'Contact Messages' => $data['counts']['contact_messages'] ?? 0,
        'Audit Logs' => $data['counts']['audit_logs'] ?? 0,
    ];
    ?>
    <?php foreach ($cards as $label => $count): ?>
        <article class="admin-summary-card">
            <span><?= e($label) ?></span>
            <strong><?= e((string)$count) ?></strong>
        </article>
    <?php endforeach; ?>
</section>

<section class="admin-coming-next">
    <h2>Admin Management</h2>
    <div>
        <a href="<?= e(site_url('/admin/plans.php')) ?>">Plans</a>
        <a href="<?= e(site_url('/admin/customers.php')) ?>">Customers</a>
        <a href="<?= e(site_url('/admin/orders.php')) ?>">Orders</a>
        <a href="<?= e(site_url('/admin/licenses.php')) ?>">Licenses</a>
        <a href="<?= e(site_url('/admin/pilot-requests.php')) ?>">Pilot Requests</a>
        <a href="<?= e(site_url('/admin/messages.php')) ?>">Messages</a>
        <a href="<?= e(site_url('/admin/audit-logs.php')) ?>">Audit Logs</a>
        <span>Device Reset Coming Soon</span>
    </div>
</section>

<?php
render_admin_table('Recent Pilot Requests', ['ID', 'Name', 'Email', 'Target', 'Status', 'Created'], $data['pilot_requests'], static function (array $row): string {
    return '<tr>'
        . '<td>' . e($row['id'] ?? '') . '</td>'
        . '<td>' . e($row['full_name'] ?? '') . '</td>'
        . '<td>' . e($row['email'] ?? '') . '</td>'
        . '<td>' . e($row['target_url'] ?? '') . '</td>'
        . '<td>' . e($row['status'] ?? '') . '</td>'
        . '<td>' . e($row['created_at'] ?? '') . '</td>'
        . '</tr>';
});

render_admin_table('Recent Orders', ['ID', 'Customer', 'Email', 'Plan', 'Status', 'Created'], $data['orders'], static function (array $row): string {
    return '<tr>'
        . '<td>' . e($row['id'] ?? '') . '</td>'
        . '<td>' . e($row['customer_name'] ?? '') . '</td>'
        . '<td>' . e($row['customer_email'] ?? '') . '</td>'
        . '<td>' . e($row['plan_name'] ?? 'Manual review') . '</td>'
        . '<td>' . e($row['status'] ?? '') . '</td>'
        . '<td>' . e($row['created_at'] ?? '') . '</td>'
        . '</tr>';
});

render_admin_table('Recent Licenses', ['ID', 'Prefix', 'Customer', 'Plan', 'Status', 'Devices', 'Created'], $data['licenses'], static function (array $row): string {
    return '<tr>'
        . '<td>' . e($row['id'] ?? '') . '</td>'
        . '<td>' . e(mask_license_key_prefix($row['license_key_prefix'] ?? '')) . '</td>'
        . '<td>' . e(admin_nullable($row['user_email'] ?? ($row['order_customer_email'] ?? null))) . '</td>'
        . '<td>' . e(admin_nullable($row['plan_name'] ?? null, 'Manual')) . '</td>'
        . '<td>' . admin_badge((string)($row['status'] ?? '')) . '</td>'
        . '<td>' . e((string)($row['activation_count'] ?? '0')) . '/' . e((string)($row['device_limit'] ?? '1')) . '</td>'
        . '<td>' . e($row['created_at'] ?? '') . '</td>'
        . '</tr>';
});

render_admin_table('Recent Contact Messages', ['ID', 'Name', 'Email', 'Subject', 'Created'], $data['contact_messages'], static function (array $row): string {
    return '<tr>'
        . '<td>' . e($row['id'] ?? '') . '</td>'
        . '<td>' . e($row['name'] ?? '') . '</td>'
        . '<td>' . e($row['email'] ?? '') . '</td>'
        . '<td>' . e($row['subject'] ?? '') . '</td>'
        . '<td>' . e($row['created_at'] ?? '') . '</td>'
        . '</tr>';
});

render_admin_table('Recent Audit Logs', ['ID', 'Action', 'Actor Type', 'Actor ID', 'Created'], $data['audit_logs'], static function (array $row): string {
    return '<tr>'
        . '<td>' . e($row['id'] ?? '') . '</td>'
        . '<td>' . e($row['action'] ?? '') . '</td>'
        . '<td>' . e($row['actor_type'] ?? '') . '</td>'
        . '<td>' . e($row['actor_id'] ?? '') . '</td>'
        . '<td>' . e($row['created_at'] ?? '') . '</td>'
        . '</tr>';
});
?>
<?php
render_admin_footer();
