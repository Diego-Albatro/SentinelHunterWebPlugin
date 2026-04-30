<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$errors = [];
$options = ['users' => [], 'orders' => [], 'plans' => []];
$form = [
    'user_id' => (string)($_GET['user_id'] ?? ''),
    'order_id' => (string)($_GET['order_id'] ?? ''),
    'plan_id' => (string)($_GET['plan_id'] ?? ''),
    'status' => 'active',
    'device_limit' => '1',
    'expires_at' => '',
];

try {
    $options = admin_license_form_options();
} catch (Throwable $exception) {
    error_log('Admin license create options failed: ' . $exception->getMessage());
    $errors[] = 'License options are temporarily unavailable.';
}

if (is_post_request()) {
    $form = array_merge($form, [
        'user_id' => (string)($_POST['user_id'] ?? ''),
        'order_id' => (string)($_POST['order_id'] ?? ''),
        'plan_id' => (string)($_POST['plan_id'] ?? ''),
        'status' => (string)($_POST['status'] ?? 'active'),
        'device_limit' => (string)($_POST['device_limit'] ?? ''),
        'expires_at' => (string)($_POST['expires_at'] ?? ''),
    ]);

    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        [$validationErrors, $data] = admin_validate_license_create($_POST);
        $errors = array_merge($errors, $validationErrors);

        if ($errors === []) {
            try {
                $created = admin_create_license($data, (int)$admin['id']);
                $_SESSION['_created_license_once'] = [
                    'id' => $created['id'],
                    'license_key' => $created['license_key'],
                ];
                redirect_to('/admin/license_view.php?id=' . (int)$created['id'] . '&created=1');
            } catch (Throwable $exception) {
                error_log('Admin license create failed: ' . $exception->getMessage());
                $errors[] = 'License could not be created. Check license key configuration and selected records.';
            }
        }
    }
}

render_admin_header('Create License');
?>
<section class="admin-hero">
    <p class="eyebrow">Create license</p>
    <h1>Create License</h1>
    <p>A raw license key is generated and shown once after creation. Only its HMAC hash and short prefix are stored.</p>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>License could not be created.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<section class="admin-panel">
    <form class="admin-form" method="post" action="<?= e(site_url('/admin/license_create.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="admin-form-grid">
            <label>
                <span>Customer user</span>
                <select name="user_id">
                    <option value="">No linked user</option>
                    <?php foreach ($options['users'] as $user): ?>
                        <option value="<?= e((string)$user['id']) ?>" <?= (string)$form['user_id'] === (string)$user['id'] ? 'selected' : '' ?>>
                            <?= e($user['primary_label'] . ' - ' . admin_nullable($user['secondary_label'] ?? null)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Order</span>
                <select name="order_id">
                    <option value="">No linked order</option>
                    <?php foreach ($options['orders'] as $order): ?>
                        <option value="<?= e((string)$order['id']) ?>" <?= (string)$form['order_id'] === (string)$order['id'] ? 'selected' : '' ?>>
                            <?= e('#' . $order['id'] . ' - ' . $order['primary_label'] . ' - ' . admin_nullable($order['secondary_label'] ?? null)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Plan</span>
                <select name="plan_id">
                    <option value="">No linked plan</option>
                    <?php foreach ($options['plans'] as $plan): ?>
                        <option value="<?= e((string)$plan['id']) ?>" <?= (string)$form['plan_id'] === (string)$plan['id'] ? 'selected' : '' ?>>
                            <?= e($plan['name'] . ' (' . $plan['code'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Status</span>
                <select name="status">
                    <?php foreach (admin_license_statuses() as $option): ?>
                        <option value="<?= e($option) ?>" <?= (string)$form['status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Device limit</span>
                <input type="number" name="device_limit" value="<?= e((string)$form['device_limit']) ?>" min="1" step="1">
            </label>
            <label>
                <span>Expires at</span>
                <input type="date" name="expires_at" value="<?= e((string)$form['expires_at']) ?>">
            </label>
        </div>
        <div class="admin-actions">
            <button class="button button--primary" type="submit">Generate License</button>
            <a class="button button--ghost" href="<?= e(site_url('/admin/licenses.php')) ?>">Cancel</a>
        </div>
    </form>
</section>
<?php
render_admin_footer();
