<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$content = site_content();
$hero = $content['hero'];
$product = $content['product'];
$pilot = $content['pilot_offer'];
$pricing = $content['pricing'];
$trust = $content['trust'];

render_header('Home', (string)$content['site']['tagline']);
?>
<section class="hero hero--landing">
    <div class="hero__content">
        <p class="eyebrow"><?= e($hero['eyebrow']) ?></p>
        <h1><?= e($hero['headline']) ?></h1>
        <p class="hero__lead"><?= e($hero['subtitle']) ?></p>
        <?= render_button_group($hero['ctas'], 'button-row hero__actions') ?>
    </div>
    <div class="hero-visual" aria-label="SentinelHunter security dashboard preview">
        <div class="shield-orbit" aria-hidden="true">
            <div class="shield-lock">
                <span class="shield-lock__bar"></span>
                <span class="shield-lock__body"></span>
            </div>
        </div>
        <div class="signal-board">
            <?php foreach ($hero['signals'] as $signal): ?>
                <div class="signal-card">
                    <span><?= e($signal['label']) ?></span>
                    <strong><?= e($signal['value']) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--compact">
    <div class="section__heading">
        <p class="eyebrow"><?= e($product['eyebrow']) ?></p>
        <h2><?= e($product['headline']) ?></h2>
        <p><?= e($product['subtitle']) ?></p>
    </div>
    <div class="feature-grid">
        <?php foreach (array_slice($product['features'], 0, 3) as $feature): ?>
            <article class="glass-card">
                <span class="card-kicker">Coverage</span>
                <h3><?= e($feature['title']) ?></h3>
                <p><?= e($feature['text']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
    <?= render_button_group($product['ctas'], 'button-row section__actions') ?>
</section>

<section class="promo-band">
    <div>
        <p class="eyebrow"><?= e($pilot['title']) ?></p>
        <h2><?= e($pilot['description']) ?></h2>
    </div>
    <div class="promo-band__price">
        <span><?= e($pilot['pricing_title']) ?></span>
        <strong><?= e($pilot['price']) ?></strong>
        <p><?= e($pilot['price_note']) ?></p>
        <?= render_button($pilot['ctas'][0]) ?>
    </div>
</section>

<section class="section">
    <div class="section__heading">
        <p class="eyebrow"><?= e($pricing['eyebrow']) ?></p>
        <h2><?= e($pricing['headline']) ?></h2>
        <p><?= e($pricing['subtitle']) ?></p>
    </div>
    <div class="pricing-grid">
        <?php foreach ($pricing['cards'] as $card): ?>
            <article class="price-card<?= !empty($card['featured']) ? ' price-card--featured' : '' ?>">
                <p class="price-card__label"><?= e($card['label']) ?></p>
                <h3><?= e($card['price']) ?></h3>
                <p><?= e($card['note']) ?></p>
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

<section class="scope-strip">
    <h2><?= e($trust['title']) ?></h2>
    <ul>
        <?php foreach ($trust['items'] as $item): ?>
            <li><?= e($item) ?></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php
render_footer();
