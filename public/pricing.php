<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$pricing = site_content()['pricing'];
$dbPlans = active_plans();

render_header('Pricing', 'Introductory SentinelHunter security review pricing.');
?>
<section class="page-hero">
    <p class="eyebrow"><?= e($pricing['eyebrow']) ?></p>
    <h1><?= e($pricing['headline']) ?></h1>
    <p><?= e($pricing['subtitle']) ?></p>
</section>

<section class="pricing-grid pricing-grid--page" aria-label="Pricing options">
    <?php if ($dbPlans !== []): ?>
        <?php foreach ($dbPlans as $plan): ?>
            <article class="price-card<?= (string)$plan['code'] === 'pilot_review' ? ' price-card--featured' : '' ?>">
                <p class="price-card__label"><?= e((string)$plan['code']) ?></p>
                <h2><?= e(format_plan_price($plan)) ?></h2>
                <p class="price-card__note"><?= e($plan['description'] ?? '') ?></p>
                <ul class="check-list">
                    <?php foreach (plan_feature_lines($plan) as $feature): ?>
                        <li><?= e($feature) ?></li>
                    <?php endforeach; ?>
                </ul>
                <?= render_button(['label' => 'Start Pilot Review', 'href' => '/pilot-review.php', 'variant' => (string)$plan['code'] === 'pilot_review' ? 'primary' : 'secondary']) ?>
            </article>
        <?php endforeach; ?>
    <?php else: ?>
        <?php foreach ($pricing['cards'] as $card): ?>
            <article class="price-card<?= !empty($card['featured']) ? ' price-card--featured' : '' ?>">
                <p class="price-card__label"><?= e($card['label']) ?></p>
                <h2><?= e($card['price']) ?></h2>
                <p class="price-card__note"><?= e($card['note']) ?></p>
                <ul class="check-list">
                    <?php foreach ($card['features'] as $feature): ?>
                        <li><?= e($feature) ?></li>
                    <?php endforeach; ?>
                </ul>
                <?= render_button(['label' => 'Start Pilot Review', 'href' => '/pilot-review.php', 'variant' => !empty($card['featured']) ? 'primary' : 'secondary']) ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php
render_footer();
