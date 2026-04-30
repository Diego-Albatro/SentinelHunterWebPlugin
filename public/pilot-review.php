<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$pilot = site_content()['pilot_offer'];
$user = current_user();
$errors = [];
$success = false;
$result = null;
$old = [
    'full_name' => $user['full_name'] ?? '',
    'company_name' => '',
    'email' => $user['email'] ?? '',
    'target_url' => '',
    'scope_notes' => '',
    'auth_bola_notes' => '',
    'business_logic_notes' => '',
    'preferred_contact_method' => '',
    'authorization_confirmed' => '',
    'scope_consent_confirmed' => '',
];

if (is_post_request()) {
    $old = [
        'full_name' => trim((string)($_POST['full_name'] ?? '')),
        'company_name' => trim((string)($_POST['company_name'] ?? '')),
        'email' => trim((string)($_POST['email'] ?? '')),
        'target_url' => trim((string)($_POST['target_url'] ?? '')),
        'scope_notes' => trim((string)($_POST['scope_notes'] ?? '')),
        'auth_bola_notes' => trim((string)($_POST['auth_bola_notes'] ?? '')),
        'business_logic_notes' => trim((string)($_POST['business_logic_notes'] ?? '')),
        'preferred_contact_method' => trim((string)($_POST['preferred_contact_method'] ?? '')),
        'authorization_confirmed' => isset($_POST['authorization_confirmed']) ? '1' : '',
        'scope_consent_confirmed' => isset($_POST['scope_consent_confirmed']) ? '1' : '',
    ];

    $identifier = auth_rate_identifier($old['email']);
    if (!rate_limit_attempt('pilot_intake', $identifier, 4, 900)) {
        $errors[] = 'Too many pilot review requests. Please wait a few minutes and try again.';
        audit_log('pilot_intake.rate_limited', ['email_hash' => hash_value(strtolower($old['email']))], $user !== null ? 'user' : 'public', null, $user['id'] ?? null);
    }

    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
        audit_log('pilot_intake.csrf_failed', ['email_hash' => hash_value(strtolower($old['email']))], $user !== null ? 'user' : 'public', null, $user['id'] ?? null);
    }

    [$validationErrors, $data] = pilot_intake_validate($_POST);
    $errors = array_merge($errors, $validationErrors);

    if ($errors === []) {
        try {
            $result = create_pilot_review_request($data, $user['id'] ?? null);
            $success = true;
            $old = [
                'full_name' => $user['full_name'] ?? '',
                'company_name' => '',
                'email' => $user['email'] ?? '',
                'target_url' => '',
                'scope_notes' => '',
                'auth_bola_notes' => '',
                'business_logic_notes' => '',
                'preferred_contact_method' => '',
                'authorization_confirmed' => '',
                'scope_consent_confirmed' => '',
            ];
        } catch (Throwable $exception) {
            error_log('Pilot intake failed: ' . $exception->getMessage());
            audit_log('pilot_intake.storage_failed', ['email_hash' => hash_value(strtolower($old['email']))], $user !== null ? 'user' : 'public', null, $user['id'] ?? null);
            $errors[] = 'The pilot review request form is temporarily unavailable. Please try again later.';
        }
    }
}

render_header('Pilot Review', 'SentinelHunter Pilot Security Review offer.');
?>
<section class="page-hero page-hero--pilot">
    <p class="eyebrow">Pilot Review</p>
    <h1><?= e($pilot['title']) ?></h1>
    <p><?= e($pilot['description']) ?></p>
    <?= render_button_group([
        ['label' => 'View Pricing', 'href' => '/pricing.php', 'variant' => 'secondary'],
        ['label' => is_logged_in() ? 'Dashboard' : 'Login', 'href' => is_logged_in() ? '/dashboard.php' : '/login.php', 'variant' => 'ghost'],
    ], 'button-row page-hero__actions') ?>
</section>

<section class="content-grid content-grid--pilot">
    <article class="glass-card content-panel">
        <h2><?= e($pilot['includes_title']) ?></h2>
        <ul class="check-list">
            <?php foreach ($pilot['includes'] as $item): ?>
                <li><?= e($item) ?></li>
            <?php endforeach; ?>
        </ul>
    </article>
    <article class="glass-card content-panel content-panel--price">
        <h2><?= e($pilot['pricing_title']) ?></h2>
        <p class="price-text"><?= e($pilot['price']) ?></p>
        <p><?= e($pilot['price_note']) ?></p>
    </article>
    <article class="glass-card content-panel content-panel--wide">
        <h2><?= e($pilot['scope_title']) ?></h2>
        <ul class="check-list">
            <?php foreach ($pilot['scope'] as $item): ?>
                <li><?= e($item) ?></li>
            <?php endforeach; ?>
        </ul>
    </article>
</section>

<section class="form-section" id="pilot-intake">
    <div class="form-copy glass-card">
        <p class="eyebrow">Manual review intake</p>
        <h2>Request the pilot review.</h2>
        <p>This form stores your authorized review request for manual review. It does not run scans, execute tests, or contact the target.</p>
    </div>
    <form class="contact-form glass-card" method="post" action="<?= e(site_url('/pilot-review.php')) ?>" novalidate>
        <?= csrf_field() ?>

        <?php if ($success): ?>
            <div class="alert alert--success" role="status">
                Pilot review request received for manual review.
                <?php if (is_array($result)): ?>
                    Reference: <?= e((string)$result['request_id']) ?>
                <?php endif; ?>
            </div>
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
            <span>Customer name</span>
            <input type="text" name="full_name" value="<?= e($old['full_name']) ?>" maxlength="160" autocomplete="name" required>
        </label>
        <label>
            <span>Company name</span>
            <input type="text" name="company_name" value="<?= e($old['company_name']) ?>" maxlength="160" autocomplete="organization">
        </label>
        <label>
            <span>Email</span>
            <input type="email" name="email" value="<?= e($old['email']) ?>" maxlength="190" autocomplete="email" required>
        </label>
        <label>
            <span>Target URL or domain</span>
            <input type="text" name="target_url" value="<?= e($old['target_url']) ?>" maxlength="255" placeholder="https://example.com" required>
        </label>
        <label>
            <span>Scope notes</span>
            <textarea name="scope_notes" rows="4" maxlength="4000" required><?= e($old['scope_notes']) ?></textarea>
        </label>
        <label>
            <span>Auth/BOLA readiness notes</span>
            <textarea name="auth_bola_notes" rows="3" maxlength="4000"><?= e($old['auth_bola_notes']) ?></textarea>
        </label>
        <label>
            <span>Business logic evidence notes</span>
            <textarea name="business_logic_notes" rows="3" maxlength="4000"><?= e($old['business_logic_notes']) ?></textarea>
        </label>
        <label>
            <span>Preferred contact method</span>
            <input type="text" name="preferred_contact_method" value="<?= e($old['preferred_contact_method']) ?>" maxlength="80" placeholder="Email">
        </label>
        <label class="checkbox-row">
            <input type="checkbox" name="authorization_confirmed" value="1" <?= $old['authorization_confirmed'] === '1' ? 'checked' : '' ?> required>
            <span>I confirm I am authorized to request testing for this target.</span>
        </label>
        <label class="checkbox-row">
            <input type="checkbox" name="scope_consent_confirmed" value="1" <?= $old['scope_consent_confirmed'] === '1' ? 'checked' : '' ?> required>
            <span>I consent to the pilot scope: one target, authorized testing only, no destructive testing, no payment/refund/checkout/coupon-abuse automation, and business logic review only with provided evidence or approved scope.</span>
        </label>
        <button class="button button--primary" type="submit">Book / Request Review</button>
    </form>
</section>
<?php
render_footer();
