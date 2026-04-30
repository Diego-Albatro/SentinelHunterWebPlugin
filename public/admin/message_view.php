<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$id = (int)($_GET['id'] ?? 0);
$errors = [];
$message = null;

if ($id <= 0) {
    http_response_code(404);
    $errors[] = 'Message was not found.';
} else {
    try {
        $message = admin_message_by_id($id);
        if ($message === null) {
            http_response_code(404);
            $errors[] = 'Message was not found.';
        }
    } catch (Throwable $exception) {
        error_log('Admin message detail failed: ' . $exception->getMessage());
        $errors[] = 'Message detail is temporarily unavailable.';
    }
}

render_admin_header('Message Detail');
?>
<section class="admin-hero">
    <p class="eyebrow">Message detail</p>
    <h1>Contact Message <?= e((string)$id) ?></h1>
    <p>Read-only message detail. No email reply flow runs from this page.</p>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<?php if ($message !== null): ?>
    <section class="admin-panel">
        <div class="admin-detail-grid">
            <div><span>ID</span><strong><?= e($message['id']) ?></strong></div>
            <div><span>Name</span><strong><?= e($message['name']) ?></strong></div>
            <div><span>Email</span><strong><?= e($message['email']) ?></strong></div>
            <div><span>Company</span><strong><?= e(admin_nullable($message['company'] ?? null)) ?></strong></div>
            <div><span>Subject</span><strong><?= e($message['subject']) ?></strong></div>
            <div><span>IP hash</span><strong><?= e(admin_nullable($message['ip_address_hash'] ?? null)) ?></strong></div>
            <div><span>User agent hash</span><strong><?= e(admin_nullable($message['user_agent_hash'] ?? null)) ?></strong></div>
            <div><span>Created</span><strong><?= e($message['created_at']) ?></strong></div>
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-panel__heading">
            <h2>Message</h2>
            <span>Read only</span>
        </div>
        <p><?= nl2br(e($message['message'])) ?></p>
    </section>
<?php endif; ?>
<?php
render_admin_footer();
