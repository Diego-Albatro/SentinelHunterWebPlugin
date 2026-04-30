<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];
$success = '';
$order = null;

if ($id <= 0) {
    http_response_code(404);
    $errors[] = 'Order was not found.';
}

if ($id > 0 && is_post_request()) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        $status = trim((string)($_POST['status'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        $errors = admin_update_order_status_notes($id, $status, $notes, (int)$admin['id']);
        if ($errors === []) {
            $success = 'Order updated.';
        }
    }
}

if ($id > 0) {
    try {
        $order = admin_order_by_id($id);
        if ($order === null) {
            http_response_code(404);
            $errors[] = 'Order was not found.';
        }
    } catch (Throwable $exception) {
        error_log('Admin order detail failed: ' . $exception->getMessage());
        $errors[] = 'Order detail is temporarily unavailable.';
    }
}

render_admin_header('Order Detail');
?>
<section class="admin-hero">
    <p class="eyebrow">Order detail</p>
    <h1>Order <?= e((string)$id) ?></h1>
    <p>Manual review status and notes only. No payment processor actions run from this page.</p>
</section>

<?php if ($success !== ''): ?>
    <div class="alert alert--success" role="status"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Order needs attention.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($order !== null): ?>
    <section class="admin-panel">
        <div class="admin-detail-grid">
            <div><span>ID</span><strong><?= e($order['id']) ?></strong></div>
            <div><span>Customer</span><strong><?= e(admin_nullable($order['customer_name'] ?? null)) ?></strong></div>
            <div><span>Email</span><strong><?= e($order['customer_email']) ?></strong></div>
            <div><span>User account</span><strong><?= e(admin_nullable($order['user_email'] ?? null)) ?></strong></div>
            <div><span>Plan</span><strong><?= e(admin_nullable($order['plan_name'] ?? null, 'Manual review')) ?></strong></div>
            <div><span>Amount</span><strong><?= e($order['amount_usd'] !== null ? '$' . number_format((float)$order['amount_usd'], 2) . ' ' . (string)$order['currency'] : 'Manual') ?></strong></div>
            <div><span>Provider</span><strong><?= e(admin_nullable($order['payment_provider'] ?? null)) ?></strong></div>
            <div><span>Reference</span><strong><?= e(admin_nullable($order['payment_reference'] ?? null)) ?></strong></div>
            <div><span>Status</span><strong><?= admin_badge((string)$order['status']) ?></strong></div>
            <div><span>Created</span><strong><?= e($order['created_at']) ?></strong></div>
            <div><span>Updated</span><strong><?= e($order['updated_at']) ?></strong></div>
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-panel__heading">
            <h2>Status Notes</h2>
            <span>Limited action</span>
        </div>
        <form class="admin-form" method="post" action="<?= e(site_url('/admin/order_view.php?id=' . $id)) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string)$id) ?>">
            <div class="admin-form-grid">
                <label>
                    <span>Status</span>
                    <select name="status">
                        <?php foreach (admin_order_statuses() as $option): ?>
                            <option value="<?= e($option) ?>" <?= (string)$order['status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <label>
                <span>Notes</span>
                <textarea name="notes" rows="6" maxlength="4000"><?= e($order['notes'] ?? '') ?></textarea>
            </label>
            <div class="admin-actions">
                <button class="button button--primary" type="submit">Update Order</button>
                <a class="button button--ghost" href="<?= e(site_url('/admin/orders.php')) ?>">Back to Orders</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<?php
render_admin_footer();
