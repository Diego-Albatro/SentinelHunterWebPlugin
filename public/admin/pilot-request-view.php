<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];
$success = '';
$request = null;

if ($id <= 0) {
    http_response_code(404);
    $errors[] = 'Pilot request was not found.';
}

if ($id > 0 && is_post_request()) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        $errors = admin_update_pilot_request_status($id, trim((string)($_POST['status'] ?? '')), (int)$admin['id']);
        if ($errors === []) {
            $success = 'Pilot request updated.';
        }
    }
}

if ($id > 0) {
    try {
        $request = admin_pilot_request_by_id($id);
        if ($request === null) {
            http_response_code(404);
            $errors[] = 'Pilot request was not found.';
        }
    } catch (Throwable $exception) {
        error_log('Admin pilot request detail failed: ' . $exception->getMessage());
        $errors[] = 'Pilot request detail is temporarily unavailable.';
    }
}

render_admin_header('Pilot Request Detail');
?>
<section class="admin-hero">
    <p class="eyebrow">Pilot request detail</p>
    <h1>Request <?= e((string)$id) ?></h1>
    <p>Manual review only. No scanner execution, target fetching, or automated testing runs from this page.</p>
</section>

<?php if ($success !== ''): ?>
    <div class="alert alert--success" role="status"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Pilot request needs attention.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($request !== null): ?>
    <section class="admin-panel">
        <div class="admin-detail-grid">
            <div><span>ID</span><strong><?= e($request['id']) ?></strong></div>
            <div><span>Name</span><strong><?= e($request['full_name']) ?></strong></div>
            <div><span>Email</span><strong><?= e($request['email']) ?></strong></div>
            <div><span>Company</span><strong><?= e(admin_nullable($request['company_name'] ?? null)) ?></strong></div>
            <div><span>Target</span><strong><?= e($request['target_url']) ?></strong></div>
            <div><span>Plan</span><strong><?= e(admin_nullable($request['plan_name'] ?? null, 'Pilot review')) ?></strong></div>
            <div><span>Order status</span><strong><?= e(admin_nullable($request['order_status'] ?? null)) ?></strong></div>
            <div><span>Status</span><strong><?= admin_badge((string)$request['status']) ?></strong></div>
            <div><span>Authorization</span><strong><?= (int)$request['authorization_confirmed'] === 1 ? 'Confirmed' : 'Not confirmed' ?></strong></div>
            <div><span>Scope consent</span><strong><?= (int)$request['scope_consent_confirmed'] === 1 ? 'Confirmed' : 'Not confirmed' ?></strong></div>
            <div><span>Preferred contact</span><strong><?= e(admin_nullable($request['preferred_contact_method'] ?? null)) ?></strong></div>
            <div><span>Created</span><strong><?= e($request['created_at']) ?></strong></div>
            <div><span>Updated</span><strong><?= e($request['updated_at']) ?></strong></div>
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-panel__heading">
            <h2>Submitted Notes</h2>
            <span>Read only</span>
        </div>
        <div class="admin-note-grid">
            <article>
                <h3>Scope Notes</h3>
                <p><?= nl2br(e(admin_nullable($request['scope_notes'] ?? null, 'No scope notes provided.'))) ?></p>
            </article>
            <article>
                <h3>Auth/BOLA Notes</h3>
                <p><?= nl2br(e(admin_nullable($request['auth_bola_notes'] ?? null, 'No Auth/BOLA notes provided.'))) ?></p>
            </article>
            <article>
                <h3>Business Logic Notes</h3>
                <p><?= nl2br(e(admin_nullable($request['business_logic_notes'] ?? null, 'No business logic notes provided.'))) ?></p>
            </article>
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-panel__heading">
            <h2>Status Update</h2>
            <span>Limited action</span>
        </div>
        <form class="admin-form" method="post" action="<?= e(site_url('/admin/pilot-request-view.php?id=' . $id)) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string)$id) ?>">
            <label>
                <span>Status</span>
                <select name="status">
                    <?php foreach (admin_pilot_request_statuses() as $option): ?>
                        <option value="<?= e($option) ?>" <?= (string)$request['status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="admin-actions">
                <button class="button button--primary" type="submit">Update Status</button>
                <a class="button button--ghost" href="<?= e(site_url('/admin/pilot-requests.php')) ?>">Back to Requests</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<?php
render_admin_footer();
