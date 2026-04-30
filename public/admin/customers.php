<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$search = trim((string)($_GET['q'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$errors = [];
$customers = [];

try {
    $customers = admin_customers_list($search, $status);
} catch (Throwable $exception) {
    error_log('Admin customers list failed: ' . $exception->getMessage());
    $errors[] = 'Customers are temporarily unavailable.';
}

render_admin_header('Customers');
?>
<section class="admin-hero">
    <p class="eyebrow">Customers</p>
    <h1>Customer Accounts</h1>
    <p>Read-only customer account visibility for Phase 4B-1. Password reset, impersonation, editing, and deletion are not included.</p>
</section>

<section class="admin-panel">
    <form class="admin-filter-form" method="get" action="<?= e(site_url('/admin/customers.php')) ?>">
        <label>
            <span>Search</span>
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Email, name, or company">
        </label>
        <label>
            <span>Status</span>
            <input type="text" name="status" value="<?= e($status) ?>" placeholder="active or pending">
        </label>
        <button class="button button--secondary" type="submit">Filter</button>
        <a class="button button--ghost" href="<?= e(site_url('/admin/customers.php')) ?>">Clear</a>
    </form>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<?php
render_admin_table('Customers', ['ID', 'Name', 'Email', 'Company', 'Status', 'Last Login', 'Created', 'Action'], $customers, static function (array $row): string {
    return '<tr>'
        . '<td>' . e($row['id'] ?? '') . '</td>'
        . '<td>' . e($row['full_name'] ?? '') . '</td>'
        . '<td>' . e($row['email'] ?? '') . '</td>'
        . '<td>' . e(admin_nullable($row['company_name'] ?? null)) . '</td>'
        . '<td>' . admin_badge((string)($row['status'] ?? '')) . '</td>'
        . '<td>' . e(admin_nullable($row['last_login_at'] ?? null)) . '</td>'
        . '<td>' . e($row['created_at'] ?? '') . '</td>'
        . '<td><a class="button button--ghost button--small" href="' . e(site_url('/admin/customer_view.php?id=' . (int)$row['id'])) . '">View</a></td>'
        . '</tr>';
});
?>
<?php
render_admin_footer();
