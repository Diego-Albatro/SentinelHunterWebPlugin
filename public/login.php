<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

if (is_logged_in()) {
    redirect_to('/dashboard.php');
}

$errors = [];
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$registered = (string)($_GET['registered'] ?? '') === '1';
$loggedOut = (string)($_GET['logged_out'] ?? '') === '1';

if (is_post_request()) {
    $password = (string)($_POST['password'] ?? '');

    if (!rate_limit_attempt('customer_login', auth_rate_identifier($email), 8, 900)) {
        $errors[] = 'Too many login attempts. Please wait a few minutes and try again.';
        audit_log('customer.login.rate_limited', ['email_hash' => hash_value($email)]);
    }

    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
        audit_log('customer.login.csrf_failed', ['email_hash' => hash_value($email)]);
    }

    $errors = array_merge($errors, validate_email_address($email, 'Email'));
    $errors = array_merge($errors, validate_required($password, 'Password'));

    if ($errors === []) {
        try {
            $user = verify_login($email, $password);
            if ($user === null) {
                audit_log('customer.login_failed', ['email_hash' => hash_value($email)]);
                $errors[] = 'Invalid email or password.';
            } else {
                login_user($user);
                update_user_last_login((int)$user['id']);
                audit_log('customer.login_success', ['email_hash' => hash_value($email)], 'user', null, (int)$user['id']);
                redirect_to('/dashboard.php');
            }
        } catch (Throwable $exception) {
            error_log('Login failed: ' . $exception->getMessage());
            $errors[] = 'Login is temporarily unavailable. Please try again later.';
        }
    }
}

render_header('Login', 'Login to SentinelHunter.');
?>
<section class="page-hero">
    <p class="eyebrow">Customer login</p>
    <h1>Access your SentinelHunter dashboard.</h1>
    <p>Track pilot review requests and manual-review order status.</p>
</section>

<section class="auth-shell">
    <form class="contact-form glass-card auth-card" method="post" action="<?= e(site_url('/login.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <?php if ($registered): ?>
            <div class="alert alert--success" role="status">Registration complete. You can log in now.</div>
        <?php endif; ?>
        <?php if ($loggedOut): ?>
            <div class="alert alert--success" role="status">You have been logged out.</div>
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
        <p class="form-note">Need an account? <a href="<?= e(site_url('/register.php')) ?>">Register</a></p>
    </form>
</section>
<?php
render_footer();
