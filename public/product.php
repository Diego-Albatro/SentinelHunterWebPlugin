<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$content = site_content();
$product = $content['product'];

render_header('Product', 'SentinelHunter product overview.');
?>
<section class="page-hero page-hero--center">
    <p class="eyebrow"><?= e($product['eyebrow']) ?></p>
    <h1><?= e($product['headline']) ?></h1>
    <p><?= e($product['subtitle']) ?></p>
    <?= render_button_group([
        ['label' => 'Start Pilot Review', 'href' => '/pilot-review.php', 'variant' => 'primary'],
        ['label' => 'Contact', 'href' => '/contact.php', 'variant' => 'secondary'],
    ], 'button-row page-hero__actions') ?>
</section>

<section class="feature-grid feature-grid--six">
    <?php foreach ($product['features'] as $feature): ?>
        <article class="glass-card glass-card--feature">
            <span class="card-kicker">Sentinel Module</span>
            <h2><?= e($feature['title']) ?></h2>
            <p><?= e($feature['text']) ?></p>
        </article>
    <?php endforeach; ?>
</section>

<section class="command-panel">
    <div>
        <p class="eyebrow">Phase boundary</p>
        <h2>Public product experience only.</h2>
        <p>Phase 1.5 upgrades the public website and centralized content configuration. It does not introduce accounts, dashboards, license activation, or payment flows.</p>
    </div>
    <?= render_button(['label' => 'Read Docs', 'href' => '/docs.php', 'variant' => 'ghost']) ?>
</section>
<?php
render_footer();
