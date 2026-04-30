<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$search = trim((string)($_GET['q'] ?? ''));
$errors = [];
$messages = [];

try {
    $messages = admin_messages_list($search);
} catch (Throwable $exception) {
    error_log('Admin messages list failed: ' . $exception->getMessage());
    $errors[] = 'Messages are temporarily unavailable.';
}

render_admin_header('Messages');
?>
<section class="admin-hero">
    <p class="eyebrow">Messages</p>
    <h1>Contact Messages</h1>
    <p>Read-only contact and support messages. Mark-reviewed and email replies are intentionally not included because the current table has no review field and no SMTP flow.</p>
</section>

<section class="admin-panel">
    <form class="admin-filter-form" method="get" action="<?= e(site_url('/admin/messages.php')) ?>">
        <label>
            <span>Search</span>
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Name, email, company, or subject">
        </label>
        <button class="button button--secondary" type="submit">Filter</button>
        <a class="button button--ghost" href="<?= e(site_url('/admin/messages.php')) ?>">Clear</a>
    </form>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<?php
render_admin_table('Messages', ['ID', 'Name', 'Email', 'Company', 'Subject', 'Created', 'Action'], $messages, static function (array $row): string {
    return '<tr>'
        . '<td>' . e($row['id'] ?? '') . '</td>'
        . '<td>' . e($row['name'] ?? '') . '</td>'
        . '<td>' . e($row['email'] ?? '') . '</td>'
        . '<td>' . e(admin_nullable($row['company'] ?? null)) . '</td>'
        . '<td>' . e($row['subject'] ?? '') . '</td>'
        . '<td>' . e($row['created_at'] ?? '') . '</td>'
        . '<td><a class="button button--ghost button--small" href="' . e(site_url('/admin/message_view.php?id=' . (int)$row['id'])) . '">View</a></td>'
        . '</tr>';
});
?>
<?php
render_admin_footer();
