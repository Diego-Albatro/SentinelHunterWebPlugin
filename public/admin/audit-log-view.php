<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$id = (int)($_GET['id'] ?? 0);
$errors = [];
$log = null;

if ($id <= 0) {
    http_response_code(404);
    $errors[] = 'Audit log was not found.';
} else {
    try {
        $log = admin_audit_log_by_id($id);
        if ($log === null) {
            http_response_code(404);
            $errors[] = 'Audit log was not found.';
        }
    } catch (Throwable $exception) {
        error_log('Admin audit log detail failed: ' . $exception->getMessage());
        $errors[] = 'Audit log detail is temporarily unavailable.';
    }
}

render_admin_header('Audit Log Detail');
?>
<section class="admin-hero">
    <p class="eyebrow">Audit log detail</p>
    <h1>Audit Log <?= e((string)$id) ?></h1>
    <p>Read-only audit context with redacted sensitive values from the audit helper.</p>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<?php if ($log !== null): ?>
    <section class="admin-panel">
        <div class="admin-detail-grid">
            <div><span>ID</span><strong><?= e($log['id']) ?></strong></div>
            <div><span>Action</span><strong><?= e($log['action']) ?></strong></div>
            <div><span>Event</span><strong><?= e(admin_nullable($log['event'] ?? null)) ?></strong></div>
            <div><span>Actor type</span><strong><?= e(admin_nullable($log['actor_type'] ?? null)) ?></strong></div>
            <div><span>Actor ID</span><strong><?= e(admin_nullable($log['actor_id'] ?? null)) ?></strong></div>
            <div><span>Actor identifier</span><strong><?= e(admin_nullable($log['actor_identifier'] ?? null)) ?></strong></div>
            <div><span>IP hash</span><strong><?= e(admin_nullable($log['ip_address_hash'] ?? null)) ?></strong></div>
            <div><span>User agent hash</span><strong><?= e(admin_nullable($log['user_agent_hash'] ?? null)) ?></strong></div>
            <div><span>Created</span><strong><?= e($log['created_at']) ?></strong></div>
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-panel__heading">
            <h2>Context JSON</h2>
            <span>Read only</span>
        </div>
        <pre class="admin-pre"><?= e(admin_format_context_json($log['context_json'] ?? null)) ?></pre>
    </section>
<?php endif; ?>
<?php
render_admin_footer();
