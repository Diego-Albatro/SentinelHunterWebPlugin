<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$action = trim((string)($_GET['action'] ?? ''));
$actorType = trim((string)($_GET['actor_type'] ?? ''));
$errors = [];
$logs = [];

try {
    $logs = admin_audit_logs_list($action, $actorType);
} catch (Throwable $exception) {
    error_log('Admin audit logs list failed: ' . $exception->getMessage());
    $errors[] = 'Audit logs are temporarily unavailable.';
}

render_admin_header('Audit Logs');
?>
<section class="admin-hero">
    <p class="eyebrow">Audit logs</p>
    <h1>Audit Logs</h1>
    <p>Read-only security and operational event trail. Logs cannot be edited or deleted from this phase.</p>
</section>

<section class="admin-panel">
    <form class="admin-filter-form" method="get" action="<?= e(site_url('/admin/audit-logs.php')) ?>">
        <label>
            <span>Action</span>
            <input type="search" name="action" value="<?= e($action) ?>" placeholder="admin.login_success">
        </label>
        <label>
            <span>Actor type</span>
            <input type="text" name="actor_type" value="<?= e($actorType) ?>" placeholder="admin, user, public">
        </label>
        <button class="button button--secondary" type="submit">Filter</button>
        <a class="button button--ghost" href="<?= e(site_url('/admin/audit-logs.php')) ?>">Clear</a>
    </form>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<?php
render_admin_table('Audit Logs', ['ID', 'Action', 'Actor Type', 'Actor ID', 'Created', 'Action'], $logs, static function (array $row): string {
    return '<tr>'
        . '<td>' . e($row['id'] ?? '') . '</td>'
        . '<td>' . e($row['action'] ?? '') . '</td>'
        . '<td>' . e(admin_nullable($row['actor_type'] ?? null)) . '</td>'
        . '<td>' . e(admin_nullable($row['actor_id'] ?? null)) . '</td>'
        . '<td>' . e($row['created_at'] ?? '') . '</td>'
        . '<td><a class="button button--ghost button--small" href="' . e(site_url('/admin/audit-log-view.php?id=' . (int)$row['id'])) . '">View</a></td>'
        . '</tr>';
});
?>
<?php
render_admin_footer();
