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
$loginHero = editable_section('login', 'hero');
$loginTitle = (string)editable_section_value($loginHero, 'title', 'Welcome Back');
$loginSubtitle = (string)editable_section_value($loginHero, 'subtitle', 'Secure access to your SentinelHunter account. Protect. Monitor. Respond.');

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
<section class="auth-page<?= e(cms_preview_section_classes($loginHero)) ?>"<?= cms_preview_section_attrs($loginHero) ?>>
    <div class="container auth-intro">
        <h1><?= e($loginTitle) ?></h1>
        <p><?= e($loginSubtitle) ?></p>
    </div>
    <div class="auth-shell">
    <form class="contact-form glass-card auth-card" method="post" action="<?= e(site_url('/login.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <span class="icon-badge auth-card__mark" aria-hidden="true">S</span>
        <h2>Sign in to your account</h2>
        <p class="form-note">Enter your credentials to continue</p>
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
            <input type="email" name="email" value="<?= e($email) ?>" maxlength="190" autocomplete="email" placeholder="you@example.com" required>
        </label>
        <label>
            <span>Password</span>
            <input type="password" name="password" autocomplete="current-password" placeholder="Enter your password" required>
        </label>
        <button class="btn btn-primary button button--primary" type="submit">Sign In</button>
        <button class="btn btn-secondary" type="button" disabled aria-disabled="true">Google sign-in coming soon</button>
        <p class="form-note">Don't have an account? <a href="<?= e(site_url('/register.php')) ?>">Register</a></p>
    </form>
    </div>

    <div class="container logo-row">
        <span>AlphaTech</span><span>NetSphere</span><span>DataFort</span><span>CyberSafe</span><span>SecurePro</span><span>CloudVertex</span>
    </div>
    <?= cms_admin_preview_edit_link($loginHero) ?>
</section>
<?php
echo render_cms_extra_blocks('login', ['hero']);
render_footer();
