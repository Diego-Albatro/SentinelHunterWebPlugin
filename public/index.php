<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$content = site_content();
$hero = $content['hero'];
$product = $content['product'];
$pilot = $content['pilot_offer'];
$homeHeroSection = editable_section('home', 'hero');
$homeHeroImage = render_editable_section_image($homeHeroSection, 'cms-section-image cms-section-image--hero');

render_header('Home', (string)$content['site']['tagline']);
?>
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="eyebrow"><?= e($hero['eyebrow']) ?></p>
            <h1>
                <?= e($hero['headline_lines'][0] ?? 'Secure. Detect.') ?><br>
                <span class="text-red"><?= e($hero['headline_lines'][1] ?? 'Respond.') ?></span>
            </h1>
            <p><?= e($hero['subtitle']) ?></p>
            <?= render_button_group($hero['ctas'], 'button-row') ?>

            <div class="signal-row" aria-label="SentinelHunter highlights">
                <?php foreach ($hero['signals'] as $signal): ?>
                    <div class="signal-item">
                        <span class="signal-dot">V</span>
                        <span><?= e($signal['label']) ?><small><?= e($signal['text']) ?></small></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="cyber-visual" aria-hidden="true">
            <?= $homeHeroImage !== '' ? $homeHeroImage : '<div class="cyber-symbol cyber-symbol--lock"></div>' ?>
        </div>
    </div>
</section>

<section class="section section-tight">
    <div class="container feature-grid">
        <?php foreach (array_slice($product['features'], 0, 4) as $feature): ?>
            <article class="feature-card">
                <span class="icon-badge" aria-hidden="true">+</span>
                <h3><?= e($feature['title']) ?></h3>
                <p><?= e($feature['text']) ?></p>
                <a class="card-link" href="<?= e(site_url('/product.php')) ?>">Learn More -></a>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="section">
    <div class="container stats-strip">
        <div class="stat-card"><span class="icon-badge">S</span><div><strong>1</strong><span>Authorized target per pilot</span></div></div>
        <div class="stat-card"><span class="icon-badge">500+</span><div><strong>Routes</strong><span>API, JS, and parameter signals</span></div></div>
        <div class="stat-card"><span class="icon-badge">T</span><div><strong>&lt; 15m</strong><span>Fast initial review triage</span></div></div>
        <div class="stat-card"><span class="icon-badge">V</span><div><strong>Report</strong><span>Client-ready summaries</span></div></div>
    </div>
</section>

<section class="section platform-section">
    <div class="container split-grid">
        <div>
            <p class="eyebrow">Our Platform</p>
            <h2>One Platform.<br><span class="text-red">Complete Protection.</span></h2>
            <p>SentinelHunter combines scanner telemetry, manual review workflows, and license-backed access into a controlled security product experience.</p>
            <ul class="check-list">
                <li>Unified visibility across discovery, scope, and reporting</li>
                <li>Auth/BOLA readiness with approved evidence handling</li>
                <li>Manual review and client-ready reporting workflow</li>
                <li>License portal foundation for controlled CLI/EXE access</li>
            </ul>
            <?= render_button(['label' => 'Explore the Platform', 'href' => '/product.php', 'variant' => 'primary']) ?>
        </div>
        <div class="dashboard-mock" aria-label="SentinelHunter dashboard preview">
            <div class="dashboard-mock__brand"><span class="brand__mark" aria-hidden="true"></span> SentinelHunter</div>
            <div class="dashboard-mock__body">
                <div class="mock-sidebar">
                    <span>Overview</span><span>Discovery</span><span>Findings</span><span>Licenses</span><span>Reports</span><span>Settings</span>
                </div>
                <div class="mock-main">
                    <div class="mock-panel"><span>Security Posture</span><div class="ring-meter"></div></div>
                    <div class="mock-panel"><span>Signals Found</span><strong>1,247</strong><div class="sparkline"></div></div>
                    <div class="mock-panel"><span>Critical Alerts</span><strong>23</strong><div class="sparkline"></div></div>
                    <div class="mock-panel mock-panel--wide"><span>Recent Findings</span><p>Access-control review, endpoint exposure, parameter evidence, and report triage.</p></div>
                    <div class="mock-panel"><span>Top Risk Areas</span><p>Auth, BOLA, exposed routes, weak gates.</p></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container promo-band">
        <div>
            <p class="eyebrow"><?= e($pilot['title']) ?></p>
            <h2>Ready to see what your <span class="text-red">pilot reveals?</span></h2>
            <p><?= e($pilot['description']) ?></p>
        </div>
        <?= render_button(['label' => 'Start Pilot Review', 'href' => '/pilot-review.php', 'variant' => 'primary']) ?>
    </div>
</section>

<section class="container section-tight">
    <p class="section-kicker">Trusted by security teams</p>
    <div class="logo-row">
        <span>AlphaTech</span><span>NetSphere</span><span>DataFort</span><span>CyberSafe</span><span>SecurePro</span><span>CloudVertex</span>
    </div>
</section>
<?php
render_footer();
