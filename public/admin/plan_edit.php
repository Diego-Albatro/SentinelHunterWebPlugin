<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];
$plan = [
    'code' => '',
    'name' => '',
    'description' => '',
    'price_min_usd' => '',
    'price_max_usd' => '',
    'billing_type' => 'manual',
    'target_limit' => '',
    'device_limit' => '1',
    'is_active' => '1',
    'sort_order' => '0',
];

if ($isEdit) {
    try {
        $loaded = admin_plan_by_id($id);
        if ($loaded === null) {
            http_response_code(404);
            $errors[] = 'Plan was not found.';
        } else {
            $plan = array_merge($plan, $loaded);
        }
    } catch (Throwable $exception) {
        error_log('Admin plan load failed: ' . $exception->getMessage());
        $errors[] = 'Plan is temporarily unavailable.';
    }
}

if (is_post_request()) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        [$validationErrors, $data] = admin_plan_validate($_POST);
        $errors = array_merge($errors, $validationErrors);
        $plan = array_merge($plan, $data);

        if ($errors === []) {
            try {
                if ($isEdit) {
                    admin_update_plan($id, $data, (int)$admin['id']);
                } else {
                    admin_create_plan($data, (int)$admin['id']);
                }

                redirect_to('/admin/plans.php?saved=1');
            } catch (PDOException $exception) {
                error_log('Admin plan save failed: ' . $exception->getMessage());
                $errors[] = 'Plan could not be saved. Check that the plan code is unique.';
            } catch (Throwable $exception) {
                error_log('Admin plan save failed: ' . $exception->getMessage());
                $errors[] = 'Plan could not be saved.';
            }
        }
    }
}

render_admin_header($isEdit ? 'Edit Plan' : 'Create Plan');
?>
<section class="admin-hero">
    <p class="eyebrow"><?= $isEdit ? 'Edit plan' : 'Create plan' ?></p>
    <h1><?= $isEdit ? 'Edit Plan' : 'Create Plan' ?></h1>
    <p>Plans remain manual records here. Checkout, payment capture, and license generation are intentionally excluded.</p>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Plan could not be saved.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<section class="admin-panel">
    <form class="admin-form" method="post" action="<?= e(site_url('/admin/plan_edit.php' . ($isEdit ? '?id=' . $id : ''))) ?>" novalidate>
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= e((string)$id) ?>">
        <?php endif; ?>

        <div class="admin-form-grid">
            <label>
                <span>Code</span>
                <input type="text" name="code" value="<?= e($plan['code'] ?? '') ?>" maxlength="80" pattern="[a-z0-9_-]+" required>
            </label>
            <label>
                <span>Name</span>
                <input type="text" name="name" value="<?= e($plan['name'] ?? '') ?>" maxlength="160" required>
            </label>
            <label>
                <span>Minimum price USD</span>
                <input type="number" name="price_min_usd" value="<?= e((string)($plan['price_min_usd'] ?? '')) ?>" min="0" step="0.01">
            </label>
            <label>
                <span>Maximum price USD</span>
                <input type="number" name="price_max_usd" value="<?= e((string)($plan['price_max_usd'] ?? '')) ?>" min="0" step="0.01">
            </label>
            <label>
                <span>Billing type</span>
                <select name="billing_type" required>
                    <?php foreach (admin_plan_billing_types() as $billingType): ?>
                        <option value="<?= e($billingType) ?>" <?= (string)($plan['billing_type'] ?? '') === $billingType ? 'selected' : '' ?>><?= e($billingType) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Target limit</span>
                <input type="number" name="target_limit" value="<?= e((string)($plan['target_limit'] ?? '')) ?>" min="0" step="1">
            </label>
            <label>
                <span>Device limit</span>
                <input type="number" name="device_limit" value="<?= e((string)($plan['device_limit'] ?? '1')) ?>" min="0" step="1" required>
            </label>
            <label>
                <span>Sort order</span>
                <input type="number" name="sort_order" value="<?= e((string)($plan['sort_order'] ?? '0')) ?>" min="0" step="1" required>
            </label>
            <label>
                <span>Status</span>
                <select name="is_active">
                    <option value="1" <?= (int)($plan['is_active'] ?? 1) === 1 ? 'selected' : '' ?>>active</option>
                    <option value="0" <?= (int)($plan['is_active'] ?? 1) === 0 ? 'selected' : '' ?>>inactive</option>
                </select>
            </label>
        </div>

        <label>
            <span>Description</span>
            <textarea name="description" rows="7" maxlength="4000"><?= e($plan['description'] ?? '') ?></textarea>
        </label>

        <div class="admin-actions">
            <button class="button button--primary" type="submit">Save Plan</button>
            <a class="button button--ghost" href="<?= e(site_url('/admin/plans.php')) ?>">Cancel</a>
        </div>
    </form>
</section>
<?php
render_admin_footer();
