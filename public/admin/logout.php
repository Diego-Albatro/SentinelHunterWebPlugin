<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();

if (is_post_request()) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        audit_log('admin.logout.csrf_failed', ['email_hash' => hash_value((string)$admin['email'])], 'admin', null, (int)$admin['id']);
        redirect_to('/admin/index.php');
    }

    audit_log('admin.logout', ['email_hash' => hash_value((string)$admin['email'])], 'admin', null, (int)$admin['id']);
    logout_admin();
    redirect_to('/admin/login.php?logged_out=1');
}

render_admin_header('Logout');
?>
<section class="admin-hero">
    <p class="eyebrow">Confirm logout</p>
    <h1>Close admin session?</h1>
    <p>This only clears admin session values. Customer session values are left untouched.</p>
    <form method="post" action="<?= e(site_url('/admin/logout.php')) ?>">
        <?= csrf_field() ?>
        <button class="button button--primary" type="submit">Logout</button>
        <a class="button button--ghost" href="<?= e(site_url('/admin/index.php')) ?>">Cancel</a>
    </form>
</section>
<?php
render_admin_footer();
