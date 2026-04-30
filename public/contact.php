<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$contact = site_content()['contact'];
$errors = [];
$success = false;
$old = [
    'name' => '',
    'email' => '',
    'company' => '',
    'subject' => '',
    'message' => '',
];

if (is_post_request()) {
    $old = [
        'name' => trim((string)($_POST['name'] ?? '')),
        'email' => trim((string)($_POST['email'] ?? '')),
        'company' => trim((string)($_POST['company'] ?? '')),
        'subject' => trim((string)($_POST['subject'] ?? '')),
        'message' => trim((string)($_POST['message'] ?? '')),
    ];

    $config = sh_config();
    $identifier = client_ip_address();
    $rateLimit = $config['rate_limit']['contact'];

    if (!rate_limit_attempt('contact_form', $identifier, $rateLimit['max_attempts'], $rateLimit['window_seconds'])) {
        $errors[] = 'Too many contact attempts. Please wait a few minutes and try again.';
        audit_log('contact.rate_limited', ['identifier' => hash_value($identifier)]);
    }

    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
        audit_log('contact.csrf_failed', ['identifier' => hash_value($identifier)]);
    }

    $errors = array_merge($errors, validate_required($old['name'], 'Name'));
    $errors = array_merge($errors, validate_string_length($old['name'], 'Name', 2, 120));
    $errors = array_merge($errors, validate_email_address($old['email'], 'Email'));
    $errors = array_merge($errors, validate_string_length($old['company'], 'Company', 0, 160));
    $errors = array_merge($errors, validate_required($old['subject'], 'Subject'));
    $errors = array_merge($errors, validate_string_length($old['subject'], 'Subject', 3, 190));
    $errors = array_merge($errors, validate_required($old['message'], 'Message'));
    $errors = array_merge($errors, validate_string_length($old['message'], 'Message', 10, 4000));

    if ($errors === []) {
        try {
            $pdo = db();
            $stmt = $pdo->prepare(
                'INSERT INTO contact_messages (name, email, company, subject, message, ip_address_hash, user_agent_hash, created_at)
                 VALUES (:name, :email, :company, :subject, :message, :ip_hash, :ua_hash, UTC_TIMESTAMP())'
            );
            $stmt->execute([
                ':name' => $old['name'],
                ':email' => $old['email'],
                ':company' => $old['company'] !== '' ? $old['company'] : null,
                ':subject' => $old['subject'],
                ':message' => $old['message'],
                ':ip_hash' => hash_value(client_ip_address()),
                ':ua_hash' => hash_value(user_agent_string()),
            ]);

            audit_log('contact.submitted', ['email_hash' => hash_value($old['email'])]);
            $success = true;
            $old = [
                'name' => '',
                'email' => '',
                'company' => '',
                'subject' => '',
                'message' => '',
            ];
        } catch (Throwable $exception) {
            error_log('Contact form storage failed: ' . $exception->getMessage());
            audit_log('contact.storage_failed', ['email_hash' => hash_value($old['email'])]);
            $errors[] = 'The contact form is temporarily unavailable. Please try again later.';
        }
    }
}

render_header('Contact', 'Contact SentinelHunter.');
?>
<section class="page-hero">
    <p class="eyebrow"><?= e($contact['eyebrow']) ?></p>
    <h1><?= e($contact['headline']) ?></h1>
    <p><?= e($contact['subtitle']) ?></p>
</section>

<section class="form-section">
    <div class="form-copy glass-card">
        <p class="eyebrow">Secure request</p>
        <h2><?= e($contact['sidebar_title']) ?></h2>
        <p><?= e($contact['sidebar_text']) ?></p>
        <ul class="contact-signals">
            <?php foreach ($contact['signals'] as $signal): ?>
                <li><?= e($signal) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <form class="contact-form glass-card" method="post" action="<?= e(site_url('/contact.php')) ?>" novalidate>
        <?= csrf_field() ?>

        <?php if ($success): ?>
            <div class="alert alert--success" role="status">Your message was received.</div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <div class="alert alert--error" role="alert">
                <strong>Please review the form.</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <label>
            <span>Name</span>
            <input type="text" name="name" value="<?= e($old['name']) ?>" maxlength="120" autocomplete="name" required>
        </label>
        <label>
            <span>Email</span>
            <input type="email" name="email" value="<?= e($old['email']) ?>" maxlength="190" autocomplete="email" required>
        </label>
        <label>
            <span>Company</span>
            <input type="text" name="company" value="<?= e($old['company']) ?>" maxlength="160" autocomplete="organization">
        </label>
        <label>
            <span>Subject</span>
            <input type="text" name="subject" value="<?= e($old['subject']) ?>" maxlength="190" required>
        </label>
        <label>
            <span>Message</span>
            <textarea name="message" rows="6" maxlength="4000" required><?= e($old['message']) ?></textarea>
        </label>
        <button class="button button--primary" type="submit">Contact</button>
    </form>
</section>
<?php
render_footer();
