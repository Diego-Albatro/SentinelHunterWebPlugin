<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';

if (admin_is_logged_in()) {
    redirect_to('/admin/index.php');
}

$errors = [];
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$next = admin_safe_next_path((string)($_GET['next'] ?? $_POST['next'] ?? '/admin/index.php'));
$loggedOut = (string)($_GET['logged_out'] ?? '') === '1';

if (is_post_request()) {
    $password = (string)($_POST['password'] ?? '');

    if (!rate_limit_attempt('admin_login', admin_rate_identifier($email), 6, 900)) {
        $errors[] = 'Too many login attempts. Please wait a few minutes and try again.';
        audit_log('admin.login.rate_limited', ['email_hash' => hash_value($email)], 'admin');
    }

    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
        audit_log('admin.login.csrf_failed', ['email_hash' => hash_value($email)], 'admin');
    }

    $errors = array_merge($errors, validate_email_address($email, 'Email'));
    $errors = array_merge($errors, validate_required($password, 'Password'));

    if ($errors === []) {
        try {
            $admin = verify_admin_login($email, $password);
            if ($admin === null) {
                audit_log('admin.login_failed', ['email_hash' => hash_value($email)], 'admin');
                $errors[] = 'Invalid email or password.';
            } else {
                login_admin($admin);
                update_admin_last_login((int)$admin['id']);
                audit_log('admin.login_success', ['email_hash' => hash_value($email)], 'admin', null, (int)$admin['id']);
                redirect_to($next);
            }
        } catch (Throwable $exception) {
            error_log('Admin login failed: ' . $exception->getMessage());
            $errors[] = 'Admin login is temporarily unavailable. Please try again later.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Admin Login | SentinelHunter</title>
    <link rel="stylesheet" href="<?= e(asset_url('/assets/css/style.css')) ?>">
    <script src="<?= e(asset_url('/assets/js/app.js')) ?>" defer></script>
</head>
<body class="<?= e(theme_body_class()) ?> admin-body">
<main class="auth-shell admin-login-shell">
    <form class="contact-form glass-card auth-card" method="post" action="<?= e(site_url('/admin/login.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <p class="eyebrow">Admin access</p>
        <h1>SentinelHunter Admin</h1>
        <p>Sign in with an active admin account.</p>

        <?php if ($loggedOut): ?>
            <div class="alert alert--success" role="status">Admin session closed.</div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <div class="alert alert--error" role="alert">
                <strong>Please review login.</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <label>
            <span>Email</span>
            <input type="email" name="email" value="<?= e($email) ?>" maxlength="190" autocomplete="email" required>
        </label>
        <label>
            <span>Password</span>
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button class="button button--primary" type="submit">Login</button>
    </form>
</main>
</body>
</html>
