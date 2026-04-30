<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$id = (int)($_GET['id'] ?? 0);
$errors = [];
$customer = null;
$orders = [];
$pilotRequests = [];

if ($id <= 0) {
    http_response_code(404);
    $errors[] = 'Customer was not found.';
} else {
    try {
        $customer = admin_customer_by_id($id);
        if ($customer === null) {
            http_response_code(404);
            $errors[] = 'Customer was not found.';
        } else {
            $orders = admin_customer_orders($id);
            $pilotRequests = admin_customer_pilot_requests($id);
        }
    } catch (Throwable $exception) {
        error_log('Admin customer detail failed: ' . $exception->getMessage());
        $errors[] = 'Customer detail is temporarily unavailable.';
    }
}

render_admin_header('Customer Detail');
?>
<section class="admin-hero">
    <p class="eyebrow">Customer detail</p>
    <h1><?= e($customer['full_name'] ?? 'Customer') ?></h1>
    <p>Read-only customer account, order, and pilot request view.</p>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<?php if ($customer !== null): ?>
    <section class="admin-panel">
        <div class="admin-detail-grid">
            <div><span>ID</span><strong><?= e($customer['id']) ?></strong></div>
            <div><span>Email</span><strong><?= e($customer['email']) ?></strong></div>
            <div><span>Company</span><strong><?= e(admin_nullable($customer['company_name'] ?? null)) ?></strong></div>
            <div><span>Status</span><strong><?= admin_badge((string)$customer['status']) ?></strong></div>
            <div><span>Email verified</span><strong><?= e(admin_nullable($customer['email_verified_at'] ?? null)) ?></strong></div>
            <div><span>Last login</span><strong><?= e(admin_nullable($customer['last_login_at'] ?? null)) ?></strong></div>
            <div><span>Created</span><strong><?= e($customer['created_at']) ?></strong></div>
            <div><span>Updated</span><strong><?= e($customer['updated_at']) ?></strong></div>
        </div>
    </section>

    <?php
    render_admin_table('Recent Customer Orders', ['ID', 'Plan', 'Email', 'Status', 'Created', 'Action'], $orders, static function (array $row): string {
        return '<tr>'
            . '<td>' . e($row['id'] ?? '') . '</td>'
            . '<td>' . e(admin_nullable($row['plan_name'] ?? null, 'Manual review')) . '</td>'
            . '<td>' . e($row['customer_email'] ?? '') . '</td>'
            . '<td>' . admin_badge((string)($row['status'] ?? '')) . '</td>'
            . '<td>' . e($row['created_at'] ?? '') . '</td>'
            . '<td><a class="button button--ghost button--small" href="' . e(site_url('/admin/order_view.php?id=' . (int)$row['id'])) . '">View</a></td>'
            . '</tr>';
    });

    render_admin_table('Recent Pilot Requests', ['ID', 'Target', 'Status', 'Created', 'Action'], $pilotRequests, static function (array $row): string {
        return '<tr>'
            . '<td>' . e($row['id'] ?? '') . '</td>'
            . '<td>' . e($row['target_url'] ?? '') . '</td>'
            . '<td>' . admin_badge((string)($row['status'] ?? '')) . '</td>'
            . '<td>' . e($row['created_at'] ?? '') . '</td>'
            . '<td><a class="button button--ghost button--small" href="' . e(site_url('/admin/pilot-request-view.php?id=' . (int)$row['id'])) . '">View</a></td>'
            . '</tr>';
    });
    ?>
<?php endif; ?>
<?php
render_admin_footer();
