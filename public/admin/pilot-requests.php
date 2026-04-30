<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$search = trim((string)($_GET['q'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$errors = [];
$requests = [];

try {
    $requests = admin_pilot_requests_list($search, $status);
} catch (Throwable $exception) {
    error_log('Admin pilot requests list failed: ' . $exception->getMessage());
    $errors[] = 'Pilot requests are temporarily unavailable.';
}

render_admin_header('Pilot Requests');
?>
<section class="admin-hero">
    <p class="eyebrow">Pilot review</p>
    <h1>Pilot Review Requests</h1>
    <p>Read-only intake visibility with manual status updates only. This page never runs scans or fetches target URLs.</p>
</section>

<section class="admin-panel">
    <form class="admin-filter-form" method="get" action="<?= e(site_url('/admin/pilot-requests.php')) ?>">
        <label>
            <span>Search</span>
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Email, name, or target">
        </label>
        <label>
            <span>Status</span>
            <select name="status">
                <option value="">Any status</option>
                <?php foreach (admin_pilot_request_statuses() as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="button button--secondary" type="submit">Filter</button>
        <a class="button button--ghost" href="<?= e(site_url('/admin/pilot-requests.php')) ?>">Clear</a>
    </form>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<?php
render_admin_table('Pilot Requests', ['ID', 'Name', 'Email', 'Target', 'Status', 'Created', 'Action'], $requests, static function (array $row): string {
    return '<tr>'
        . '<td>' . e($row['id'] ?? '') . '</td>'
        . '<td>' . e($row['full_name'] ?? '') . '</td>'
        . '<td>' . e($row['email'] ?? '') . '</td>'
        . '<td>' . e($row['target_url'] ?? '') . '</td>'
        . '<td>' . admin_badge((string)($row['status'] ?? '')) . '</td>'
        . '<td>' . e($row['created_at'] ?? '') . '</td>'
        . '<td><a class="button button--ghost button--small" href="' . e(site_url('/admin/pilot-request-view.php?id=' . (int)$row['id'])) . '">View</a></td>'
        . '</tr>';
}, 'Limited actions');
?>
<?php
render_admin_footer();
