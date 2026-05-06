<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

if (is_logged_in()) {
    redirect_to('/dashboard.php');
}

$errors = [];
$old = [
    'full_name' => '',
    'company_name' => '',
    'email' => '',
];
$registerHero = editable_section('register', 'hero');
$registerTitle = (string)editable_section_value($registerHero, 'title', 'Create your account.');
$registerSubtitle = (string)editable_section_value($registerHero, 'subtitle', 'Track pilot review requests, manual-review orders, and future license portal access.');

if (is_post_request()) {
    $old = [
        'full_name' => trim((string)($_POST['full_name'] ?? '')),
        'company_name' => trim((string)($_POST['company_name'] ?? '')),
        'email' => strtolower(trim((string)($_POST['email'] ?? ''))),
    ];
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if (!rate_limit_attempt('customer_register', auth_rate_identifier($old['email']), 5, 900)) {
        $errors[] = 'Too many registration attempts. Please wait a few minutes and try again.';
        audit_log('customer.register.rate_limited', ['email_hash' => hash_value($old['email'])]);
    }

    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
        audit_log('customer.register.csrf_failed', ['email_hash' => hash_value($old['email'])]);
    }

    $errors = array_merge($errors, validate_required($old['full_name'], 'Full name'));
    $errors = array_merge($errors, validate_string_length($old['full_name'], 'Full name', 2, 160));
    $errors = array_merge($errors, validate_string_length($old['company_name'], 'Company name', 0, 160));
    $errors = array_merge($errors, validate_email_address($old['email'], 'Email'));

    if (strlen($password) < 12) {
        $errors[] = 'Password must be at least 12 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Password confirmation must match.';
    }

    if ($errors === []) {
        try {
            if (find_user_by_email($old['email']) !== null) {
                $errors[] = 'An account with this email already exists.';
            } else {
                $userId = create_user($old['email'], $password, $old['full_name'], $old['company_name']);
                audit_log('customer.registered', ['email_hash' => hash_value($old['email'])], 'user', null, $userId);
                redirect_to('/login.php?registered=1');
            }
        } catch (Throwable $exception) {
            error_log('Registration failed: ' . $exception->getMessage());
            $errors[] = 'Registration is temporarily unavailable. Please try again later.';
        }
    }
}

render_header('Register', 'Create a SentinelHunter customer account.');
?>
<section class="auth-page<?= e(cms_preview_section_classes($registerHero)) ?>"<?= cms_preview_section_attrs($registerHero) ?>>
    <div class="container auth-intro">
        <h1><?= e($registerTitle) ?></h1>
        <p><?= e($registerSubtitle) ?></p>
    </div>
    <div class="auth-shell">
    <form class="contact-form glass-card auth-card" method="post" action="<?= e(site_url('/register.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <span class="icon-badge auth-card__mark" aria-hidden="true">S</span>
        <h2>Register for SentinelHunter</h2>
        <p class="form-note">Use a 12+ character password. Raw passwords are never stored.</p>
        <?php if ($errors !== []): ?>
            <div class="alert alert--error" role="alert">
                <strong>Please review registration.</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <label>
            <span>Full name</span>
            <input type="text" name="full_name" value="<?= e($old['full_name']) ?>" maxlength="160" autocomplete="name" placeholder="Your name" required>
        </label>
        <label>
            <span>Company name</span>
            <input type="text" name="company_name" value="<?= e($old['company_name']) ?>" maxlength="160" autocomplete="organization" placeholder="Company">
        </label>
        <label>
            <span>Email</span>
            <input type="email" name="email" value="<?= e($old['email']) ?>" maxlength="190" autocomplete="email" placeholder="you@example.com" required>
        </label>
        <label>
            <span>Password</span>
            <input type="password" name="password" minlength="12" autocomplete="new-password" placeholder="At least 12 characters" required>
        </label>
        <label>
            <span>Confirm password</span>
            <input type="password" name="confirm_password" minlength="12" autocomplete="new-password" placeholder="Repeat password" required>
        </label>
        <button class="btn btn-primary button button--primary" type="submit">Register</button>
        <p class="form-note">Already have an account? <a href="<?= e(site_url('/login.php')) ?>">Login</a></p>
    </form>
    </div>
    <?= cms_admin_preview_edit_link($registerHero) ?>
</section>
<?php
echo render_cms_extra_blocks('register', ['hero']);
render_footer();
