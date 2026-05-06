<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$pricing = site_content()['pricing'];
$pricingHeroSection = editable_section('pricing', 'hero');
$pricingHeroImage = render_editable_section_image($pricingHeroSection, 'cms-section-image cms-section-image--hero');
$pricingFaqSection = function_exists('cms_get_first_section_by_type') ? (cms_get_first_section_by_type('pricing', 'faq') ?? cms_get_first_section_by_type('pricing', 'faq_accordion')) : null;
$pricingFaqJson = function_exists('cms_decode_content_json') ? cms_decode_content_json($pricingFaqSection, []) : [];
$pricingFaqs = is_array($pricingFaqJson) && function_exists('site_editor_first_json_list') ? site_editor_first_json_list($pricingFaqJson, ['items', 'faq']) : [];
$dbPlans = active_plans();
$cards = [];

if ($dbPlans !== []) {
    foreach ($dbPlans as $plan) {
        $cards[] = [
            'label' => (string)($plan['name'] ?? $plan['code']),
            'price' => format_plan_price($plan),
            'note' => (string)($plan['description'] ?? ''),
            'features' => plan_feature_lines($plan),
            'featured' => (string)$plan['code'] === 'pilot_review',
            'cta' => ['label' => 'Start Pilot Review', 'href' => '/pilot-review.php', 'variant' => (string)$plan['code'] === 'pilot_review' ? 'primary' : 'secondary'],
        ];
    }
} else {
    $cards = $pricing['cards'];
}
$pricingHeadlineLines = function_exists('site_editor_headline_lines')
    ? site_editor_headline_lines((string)($pricing['headline'] ?? 'Simple Pricing. Serious Security.'), ['Simple Pricing.', 'Serious Security.'])
    : ['Simple Pricing.', 'Serious Security.'];

render_header('Pricing', 'Introductory SentinelHunter security review pricing.');
?>
<section class="hero<?= e(cms_preview_section_classes($pricingHeroSection)) ?>"<?= cms_preview_section_attrs($pricingHeroSection) ?>>
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="eyebrow"><?= e($pricing['eyebrow']) ?></p>
            <h1><?= e($pricingHeadlineLines[0] ?? 'Simple Pricing.') ?><br><span class="text-red"><?= e($pricingHeadlineLines[1] ?? 'Serious Security.') ?></span></h1>
            <p><?= e($pricing['subtitle']) ?></p>
            <div class="signal-row">
                <div class="signal-item"><span class="signal-dot">V</span><span>No hidden checkout<small>Manual review only</small></span></div>
                <div class="signal-item"><span class="signal-dot">V</span><span>Authorized scope<small>One approved target for pilot</small></span></div>
            </div>
        </div>
        <div class="cyber-visual" aria-hidden="true">
            <?= $pricingHeroImage !== '' ? $pricingHeroImage : '<div class="cyber-symbol cyber-symbol--lock"></div>' ?>
        </div>
    </div>
    <?= cms_admin_preview_edit_link($pricingHeroSection) ?>
</section>

<section class="section section-tight">
    <div class="container pricing-grid" aria-label="Pricing options">
        <?php foreach ($cards as $card): ?>
            <article class="price-card<?= !empty($card['featured']) ? ' price-card--featured' : '' ?>">
                <?php if (!empty($card['featured'])): ?>
                    <span class="badge">Most Popular</span>
                <?php endif; ?>
                <p class="price-card__label"><?= e($card['label']) ?></p>
                <h2><?= e($card['price']) ?></h2>
                <p class="price-card__note"><?= e($card['note']) ?></p>
                <ul class="check-list">
                    <?php foreach ($card['features'] as $feature): ?>
                        <li><?= e($feature) ?></li>
                    <?php endforeach; ?>
                </ul>
                <?= render_button($card['cta']) ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2>Compare Plans</h2>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Capability</th><th>Pilot Review</th><th>Expanded</th><th>License Portal</th></tr>
                </thead>
                <tbody>
                    <tr><td>Authorized target review</td><td>Yes</td><td>Yes</td><td>Custom</td></tr>
                    <tr><td>API, JavaScript, parameter discovery</td><td>Yes</td><td>Yes</td><td>Optional</td></tr>
                    <tr><td>Auth/BOLA readiness</td><td>Yes</td><td>Yes</td><td>Custom</td></tr>
                    <tr><td>Business logic dry run</td><td>With evidence</td><td>With scope</td><td>Custom</td></tr>
                    <tr><td>JSON and HTML reports</td><td>Yes</td><td>Yes</td><td>Custom</td></tr>
                    <tr><td>Payment checkout</td><td>No</td><td>No</td><td>No</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="section<?= e(cms_preview_section_classes($pricingFaqSection)) ?>"<?= cms_preview_section_attrs($pricingFaqSection) ?>>
    <div class="container">
        <h2>Frequently Asked Questions</h2>
        <div class="faq-grid" data-accordion>
            <?php
            $faqs = [
                ['Can I pay online today?', 'No. Payment checkout is intentionally not enabled yet. Pilot requests are reviewed manually.'],
                ['What does the pilot include?', 'One authorized target, discovery coverage, false-positive gating, Auth/BOLA readiness, and client-ready reports.'],
                ['Can I request a larger scope?', 'Yes. Use the contact form for expanded review or license portal planning.'],
                ['Is destructive testing included?', 'No. The pilot scope excludes destructive testing and payment/refund/checkout abuse automation.'],
            ];
            if ($pricingFaqs !== []) {
                $faqs = [];
                foreach ($pricingFaqs as $faq) {
                    if (is_array($faq)) {
                        $faqs[] = [(string)($faq['question'] ?? ''), (string)($faq['answer'] ?? '')];
                    }
                }
            }
            ?>
            <?php foreach ($faqs as $index => $faq): ?>
                <div class="faq-item<?= $index === 0 ? ' is-open' : '' ?>">
                    <button class="faq-question" type="button"><span><?= e($faq[0]) ?></span><span>+</span></button>
                    <div class="faq-answer"><p><?= e($faq[1]) ?></p></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?= cms_admin_preview_edit_link($pricingFaqSection) ?>
</section>

<section class="section">
    <div class="container cta-band">
        <div>
            <p class="eyebrow">Need a custom solution?</p>
            <h2>Enterprise-grade security.<br><span class="text-red">Built for you.</span></h2>
            <p>Discuss deployment, license portal readiness, and approved review boundaries with SentinelHunter.</p>
        </div>
        <?= render_button(['label' => 'Contact Sales', 'href' => '/contact.php', 'variant' => 'secondary']) ?>
    </div>
</section>

<section class="container section-tight">
    <p class="section-kicker">Trusted by security teams</p>
    <div class="logo-row">
        <span>AlphaTech</span><span>NetSphere</span><span>DataFort</span><span>CyberSafe</span><span>SecurePro</span><span>CloudVertex</span>
    </div>
</section>
<?php
echo render_cms_extra_blocks('pricing', ['hero', 'cards', (string)($pricingFaqSection['section_key'] ?? '')]);
render_footer();
