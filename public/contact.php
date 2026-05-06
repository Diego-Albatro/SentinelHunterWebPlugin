<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$contact = site_content()['contact'];
$contactHeroSection = editable_section('contact', 'hero');
$contactHeroImage = render_editable_section_image($contactHeroSection, 'cms-section-image cms-section-image--hero');
$contactHeadlineLines = function_exists('site_editor_headline_lines')
    ? site_editor_headline_lines((string)($contact['headline'] ?? "Talk to a Security Expert. We're listening."), ['Talk to a Security Expert.', "We're listening."])
    : ['Talk to a Security Expert.', "We're listening."];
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
<section class="hero<?= e(cms_preview_section_classes($contactHeroSection)) ?>"<?= cms_preview_section_attrs($contactHeroSection) ?>>
    <div class="container contact-layout">
        <div class="cyber-visual" aria-hidden="true">
            <?= $contactHeroImage !== '' ? $contactHeroImage : '<div class="cyber-symbol cyber-symbol--headset"></div>' ?>
        </div>
        <div class="hero-copy">
            <p class="eyebrow"><?= e($contact['eyebrow']) ?></p>
            <h1><?= e($contactHeadlineLines[0] ?? 'Talk to a Security Expert.') ?><br><span class="text-red"><?= e($contactHeadlineLines[1] ?? "We're listening.") ?></span></h1>
            <p><?= e($contact['subtitle']) ?></p>
            <div class="contact-signals">
                <?php foreach ($contact['signals'] as $signal): ?>
                    <div class="signal-item"><span class="signal-dot">V</span><span><?= e($signal) ?></span></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?= cms_admin_preview_edit_link($contactHeroSection) ?>
</section>

<section class="section section-tight">
    <div class="container contact-layout">
        <div>
            <div class="contact-card-grid">
                <article class="feature-card"><span class="icon-badge">@</span><h3>Email Us</h3><p>support@sentinelhunter.local</p><p>We aim to respond within one business day.</p></article>
                <article class="feature-card"><span class="icon-badge">P</span><h3>Call Us</h3><p>Scheduled calls after request review.</p><p>Remote-first security support.</p></article>
                <article class="feature-card"><span class="icon-badge">L</span><h3>License Portal</h3><p>Questions about activation, device reset, or account access.</p></article>
                <article class="feature-card"><span class="icon-badge">T</span><h3>Response Time</h3><p><span class="text-red">&lt; 1 business day</span></p><p>For scoped pilot and portal requests.</p></article>
            </div>
        </div>

        <form class="contact-form glass-card" method="post" action="<?= e(site_url('/contact.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <h2>Send us a Message</h2>
            <p>Fill out the form and our team will get back to you shortly.</p>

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

            <label><span>Full name</span><input type="text" name="name" value="<?= e($old['name']) ?>" maxlength="120" autocomplete="name" required></label>
            <label><span>Work email</span><input type="email" name="email" value="<?= e($old['email']) ?>" maxlength="190" autocomplete="email" required></label>
            <label><span>Company</span><input type="text" name="company" value="<?= e($old['company']) ?>" maxlength="160" autocomplete="organization"></label>
            <label><span>Use case</span><input type="text" name="subject" value="<?= e($old['subject']) ?>" maxlength="190" placeholder="Pilot review, license portal, deployment..." required></label>
            <label><span>Message</span><textarea name="message" rows="6" maxlength="4000" placeholder="Tell us about your requirements..." required><?= e($old['message']) ?></textarea></label>
            <button class="btn btn-primary button button--primary" type="submit">Submit Message</button>
            <p class="form-note">Your information is stored securely and never printed publicly.</p>
        </form>
    </div>
</section>

<section class="section">
    <div class="container cta-band">
        <div>
            <p class="eyebrow">Ready to strengthen your security posture?</p>
            <h2>Discover how SentinelHunter can help detect, review, and report.</h2>
        </div>
        <?= render_button_group([
            ['label' => 'Get Started', 'href' => '/pilot-review.php', 'variant' => 'primary'],
            ['label' => 'Request a Demo', 'href' => '/contact.php', 'variant' => 'secondary'],
        ], 'button-row') ?>
    </div>
</section>
<?php
echo render_cms_extra_blocks('contact', ['hero']);
render_footer();
