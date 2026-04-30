<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$search = trim((string)($_GET['q'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$errors = [];
$orders = [];

try {
    $orders = admin_orders_list($search, $status);
} catch (Throwable $exception) {
    error_log('Admin orders list failed: ' . $exception->getMessage());
    $errors[] = 'Orders are temporarily unavailable.';
}

render_admin_header('Orders');
?>
<section class="admin-hero">
    <p class="eyebrow">Orders</p>
    <h1>Orders</h1>
    <p>Read-only order visibility with manual status and note updates only. No payment capture, checkout, or refund automation is included.</p>
</section>

<section class="admin-panel">
    <form class="admin-filter-form" method="get" action="<?= e(site_url('/admin/orders.php')) ?>">
        <label>
            <span>Search</span>
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Email, name, or reference">
        </label>
        <label>
            <span>Status</span>
            <select name="status">
                <option value="">Any status</option>
                <?php foreach (admin_order_statuses() as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="button button--secondary" type="submit">Filter</button>
        <a class="button button--ghost" href="<?= e(site_url('/admin/orders.php')) ?>">Clear</a>
    </form>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<?php
render_admin_table('Orders', ['ID', 'Customer', 'Email', 'Plan', 'Amount', 'Status', 'Created', 'Action'], $orders, static function (array $row): string {
    $amount = $row['amount_usd'] !== null ? '$' . number_format((float)$row['amount_usd'], 2) . ' ' . (string)$row['currency'] : 'Manual';

    return '<tr>'
        . '<td>' . e($row['id'] ?? '') . '</td>'
        . '<td>' . e(admin_nullable($row['customer_name'] ?? null)) . '</td>'
        . '<td>' . e($row['customer_email'] ?? '') . '</td>'
        . '<td>' . e(admin_nullable($row['plan_name'] ?? null, 'Manual review')) . '</td>'
        . '<td>' . e($amount) . '</td>'
        . '<td>' . admin_badge((string)($row['status'] ?? '')) . '</td>'
        . '<td>' . e($row['created_at'] ?? '') . '</td>'
        . '<td><a class="button button--ghost button--small" href="' . e(site_url('/admin/order_view.php?id=' . (int)$row['id'])) . '">View</a></td>'
        . '</tr>';
}, 'Limited actions');
?>
<?php
render_admin_footer();
