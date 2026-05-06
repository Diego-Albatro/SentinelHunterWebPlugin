<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$pilot = site_content()['pilot_offer'];
$pilotHero = editable_section('pilot_review', 'hero');
$pilotHeroImage = render_editable_section_image($pilotHero, 'cms-section-image cms-section-image--hero');
$pilotHeadline = (string)editable_section_value($pilotHero, 'title', 'See what your pilot revealed.');
$pilotHeadlineLines = function_exists('site_editor_headline_lines')
    ? site_editor_headline_lines($pilotHeadline, ['See what your', 'pilot revealed.'])
    : ['See what your', 'pilot revealed.'];
$pilotTimelineSection = function_exists('cms_get_first_section_by_type') ? (cms_get_first_section_by_type('pilot_review', 'timeline') ?? cms_get_first_section_by_type('pilot_review', 'process_timeline')) : null;
$pilotTimelineJson = function_exists('cms_decode_content_json') ? cms_decode_content_json($pilotTimelineSection, []) : [];
$pilotTimeline = is_array($pilotTimelineJson) && function_exists('site_editor_first_json_list') ? site_editor_first_json_list($pilotTimelineJson, ['items', 'timeline']) : [];
if ($pilotTimeline === []) {
    $pilotTimeline = [
        ['step' => '1', 'title' => 'Analyze', 'body' => 'Confirm scope, target, evidence, and boundaries.'],
        ['step' => '2', 'title' => 'Evaluate', 'body' => 'Review discovery coverage and false-positive gates.'],
        ['step' => '3', 'title' => 'Advise', 'body' => 'Deliver summaries, findings, and recommended next steps.'],
    ];
}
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
<section class="hero<?= e(cms_preview_section_classes($pilotHero)) ?>"<?= cms_preview_section_attrs($pilotHero) ?>>
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="eyebrow">Pilot Review</p>
            <h1><?= e($pilotHeadlineLines[0] ?? 'See what your') ?><br><span class="text-red"><?= e($pilotHeadlineLines[1] ?? 'pilot revealed.') ?></span></h1>
            <p><?= e($pilot['description']) ?></p>
            <?= render_button_group($pilot['ctas'], 'button-row') ?>
            <div class="signal-row">
                <div class="signal-item"><span class="signal-dot">1</span><span>Objective review<small>Authorized target only</small></span></div>
                <div class="signal-item"><span class="signal-dot">2</span><span>Actionable insights<small>Coverage and false-positive gates</small></span></div>
                <div class="signal-item"><span class="signal-dot">3</span><span>Clear next steps<small>Executive and technical summary</small></span></div>
            </div>
        </div>
        <div class="cyber-visual" aria-hidden="true">
            <?= $pilotHeroImage !== '' ? $pilotHeroImage : '<div class="cyber-symbol cyber-symbol--search"></div>' ?>
        </div>
    </div>
    <?= cms_admin_preview_edit_link($pilotHero) ?>
</section>

<section class="section section-tight">
    <div class="container split-grid">
        <div>
            <p class="eyebrow">What you get</p>
            <h2>Clarity. Confidence.<br><span class="text-red">A plan to scale.</span></h2>
            <div class="feature-grid feature-grid--six">
                <?php foreach (array_slice($pilot['includes'], 0, 6) as $item): ?>
                    <article class="feature-card">
                        <span class="icon-badge">+</span>
                        <h3><?= e($item) ?></h3>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="stats-strip">
            <div class="stat-card"><span class="icon-badge">R</span><div><strong>78%</strong><span>Risk reduction focus</span></div></div>
            <div class="stat-card"><span class="icon-badge">I</span><div><strong>1,247</strong><span>Signals triaged</span></div></div>
            <div class="stat-card"><span class="icon-badge">C</span><div><strong>+41%</strong><span>Coverage clarity</span></div></div>
            <div class="stat-card"><span class="icon-badge">S</span><div><strong>96%</strong><span>Client-ready goal</span></div></div>
        </div>
    </div>
</section>

<section class="section<?= e(cms_preview_section_classes($pilotTimelineSection)) ?>"<?= cms_preview_section_attrs($pilotTimelineSection) ?>>
    <div class="container two-column">
        <div>
            <p class="eyebrow">Our 3-step pilot review process</p>
            <h2>Review, evaluate, <span class="text-red">advise.</span></h2>
        </div>
        <div class="timeline">
            <?php foreach ($pilotTimeline as $item): ?>
                <?php if (is_array($item)): ?>
                    <article class="timeline-step glass-card"><strong><?= e((string)($item['step'] ?? $item['icon'] ?? '')) ?></strong><h3><?= e((string)($item['title'] ?? 'Step')) ?></h3><p><?= e((string)($item['body'] ?? '')) ?></p></article>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?= cms_admin_preview_edit_link($pilotTimelineSection) ?>
</section>

<section class="section platform-section">
    <div class="container split-grid">
        <div class="dashboard-mock">
            <div class="dashboard-mock__brand"><span class="brand__mark" aria-hidden="true"></span> Pilot Review Dashboard</div>
            <div class="mock-main">
                <div class="mock-panel"><span>Overall Pilot Score</span><div class="ring-meter"></div></div>
                <div class="mock-panel"><span>Findings by Severity</span><strong>82</strong><div class="sparkline"></div></div>
                <div class="mock-panel"><span>Risk Trend</span><div class="sparkline"></div></div>
                <div class="mock-panel mock-panel--wide"><span>Key Takeaways</span><p>Coverage, false-positive gates, scope gaps, and report-ready next steps.</p></div>
            </div>
        </div>
        <div>
            <p class="eyebrow">Introductory Pilot Pricing</p>
            <h2><?= e($pilot['price']) ?> <span class="text-red">one-time.</span></h2>
            <p><?= e($pilot['price_note']) ?></p>
            <ul class="check-list">
                <?php foreach ($pilot['scope'] as $item): ?>
                    <li><?= e($item) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>

<section class="section" id="pilot-intake">
    <div class="container form-section">
        <div class="form-copy glass-card">
            <p class="eyebrow">Manual Review Intake</p>
            <h2>Book your <span class="text-red">pilot review.</span></h2>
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

            <label><span>Customer name</span><input type="text" name="full_name" value="<?= e($old['full_name']) ?>" maxlength="160" autocomplete="name" required></label>
            <label><span>Company name</span><input type="text" name="company_name" value="<?= e($old['company_name']) ?>" maxlength="160" autocomplete="organization"></label>
            <label><span>Email</span><input type="email" name="email" value="<?= e($old['email']) ?>" maxlength="190" autocomplete="email" required></label>
            <label><span>Target URL or domain</span><input type="text" name="target_url" value="<?= e($old['target_url']) ?>" maxlength="255" placeholder="https://example.com" required></label>
            <label><span>Scope notes</span><textarea name="scope_notes" rows="4" maxlength="4000" required><?= e($old['scope_notes']) ?></textarea></label>
            <label><span>Auth/BOLA readiness notes</span><textarea name="auth_bola_notes" rows="3" maxlength="4000"><?= e($old['auth_bola_notes']) ?></textarea></label>
            <label><span>Business logic evidence notes</span><textarea name="business_logic_notes" rows="3" maxlength="4000"><?= e($old['business_logic_notes']) ?></textarea></label>
            <label><span>Preferred contact method</span><input type="text" name="preferred_contact_method" value="<?= e($old['preferred_contact_method']) ?>" maxlength="80" placeholder="Email"></label>
            <label class="checkbox-row">
                <input type="checkbox" name="authorization_confirmed" value="1" <?= $old['authorization_confirmed'] === '1' ? 'checked' : '' ?> required>
                <span>I confirm I am authorized to request testing for this target.</span>
            </label>
            <label class="checkbox-row">
                <input type="checkbox" name="scope_consent_confirmed" value="1" <?= $old['scope_consent_confirmed'] === '1' ? 'checked' : '' ?> required>
                <span>I consent to the pilot scope: one target, authorized testing only, no destructive testing, no payment/refund/checkout/coupon-abuse automation, and business logic review only with provided evidence or approved scope.</span>
            </label>
            <button class="btn btn-primary button button--primary" type="submit">Book / Request Review</button>
        </form>
    </div>
</section>
<?php
echo render_cms_extra_blocks('pilot_review', ['hero', 'details', (string)($pilotTimelineSection['section_key'] ?? '')]);
render_footer();
