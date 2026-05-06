<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$content = site_content();
$product = $content['product'];
$productHeroSection = editable_section('product', 'hero');
$productHeroImage = render_editable_section_image($productHeroSection, 'cms-section-image cms-section-image--hero');
$productFeaturesSection = function_exists('cms_get_section') ? cms_get_section('product', 'features') : null;
$productHeadlineLines = function_exists('site_editor_headline_lines')
    ? site_editor_headline_lines((string)($product['headline'] ?? 'One Platform. Total Visibility.'), ['One Platform.', 'Total Visibility.'])
    : ['One Platform.', 'Total Visibility.'];

render_header('Product', 'SentinelHunter product overview.');
?>
<section class="hero<?= e(cms_preview_section_classes($productHeroSection)) ?>"<?= cms_preview_section_attrs($productHeroSection) ?>>
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="eyebrow"><?= e($product['eyebrow']) ?></p>
            <h1><?= e($productHeadlineLines[0] ?? 'One Platform.') ?><br><span class="text-red"><?= e($productHeadlineLines[1] ?? 'Total Visibility.') ?></span></h1>
            <p><?= e($product['subtitle']) ?></p>
            <?= render_button_group([
                ['label' => 'Request a Demo', 'href' => '/contact.php', 'variant' => 'primary'],
                ['label' => 'Explore the Platform', 'href' => '#platform-overview', 'variant' => 'secondary'],
            ], 'button-row') ?>
            <div class="signal-row">
                <div class="signal-item"><span class="signal-dot">V</span><span>Real-time protection<small>Authorized scanner workflow</small></span></div>
                <div class="signal-item"><span class="signal-dot">V</span><span>AI-ready insights<small>Evidence-driven review</small></span></div>
                <div class="signal-item"><span class="signal-dot">V</span><span>Unified platform<small>Portal, license, reports</small></span></div>
            </div>
        </div>
        <div class="cyber-visual cyber-visual--dashboard">
            <?php if ($productHeroImage !== ''): ?>
                <?= $productHeroImage ?>
            <?php else: ?>
            <div class="dashboard-mock">
                <div class="dashboard-mock__brand"><span class="brand__mark" aria-hidden="true"></span> SentinelHunter</div>
                <div class="dashboard-mock__body">
                    <div class="mock-sidebar">
                        <span>Overview</span><span>APIs</span><span>JavaScript</span><span>Auth/BOLA</span><span>Reports</span>
                    </div>
                    <div class="mock-main">
                        <div class="mock-panel"><span>Posture</span><div class="ring-meter"></div></div>
                        <div class="mock-panel"><span>Signals</span><strong>1,247</strong><div class="sparkline"></div></div>
                        <div class="mock-panel"><span>Alerts</span><strong>23</strong><div class="sparkline"></div></div>
                        <div class="mock-panel mock-panel--wide"><span>Discovery Trend</span><div class="sparkline"></div></div>
                        <div class="mock-panel"><span>Top Risks</span><p>BOLA, gates, exposed APIs.</p></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?= cms_admin_preview_edit_link($productHeroSection) ?>
</section>

<section class="section<?= e(cms_preview_section_classes($productFeaturesSection)) ?>"<?= cms_preview_section_attrs($productFeaturesSection) ?>>
    <div class="container">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Platform Modules</p>
                <h2>Security, unified.<br><span class="text-red">Built for every need.</span></h2>
            </div>
            <p>Each module supports a focused, authorized review process without changing scanner detection logic or scope rules.</p>
        </div>
        <div class="feature-grid feature-grid--six">
            <?php foreach ($product['features'] as $feature): ?>
                <article class="feature-card">
                    <span class="icon-badge" aria-hidden="true">+</span>
                    <h3><?= e($feature['title']) ?></h3>
                    <p><?= e($feature['text']) ?></p>
                    <a class="card-link" href="<?= e(site_url('/docs.php')) ?>">Learn More -></a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
    <?= cms_admin_preview_edit_link($productFeaturesSection) ?>
</section>

<section id="platform-overview" class="section platform-section">
    <div class="container split-grid">
        <div>
            <p class="eyebrow">Platform Dashboard</p>
            <h2>Everything you need.<br><span class="text-red">In one view.</span></h2>
            <p>A unified command center for license-backed scanner access, pilot request intake, manual review status, and report delivery readiness.</p>
            <ul class="check-list">
                <li>API, JavaScript, and parameter discovery at a glance</li>
                <li>Auth/BOLA readiness and evidence notes</li>
                <li>Manual review orders and pilot statuses</li>
                <li>License-backed CLI/EXE access for controlled release</li>
            </ul>
            <?= render_button(['label' => 'Start Pilot Review', 'href' => '/pilot-review.php', 'variant' => 'primary']) ?>
        </div>
        <div class="dashboard-mock">
            <div class="dashboard-mock__brand"><span class="brand__mark" aria-hidden="true"></span> SentinelHunter Control</div>
            <div class="mock-main">
                <div class="mock-panel"><span>Coverage</span><strong>82</strong><div class="sparkline"></div></div>
                <div class="mock-panel"><span>Targets</span><strong>1</strong><p>Authorized pilot scope</p></div>
                <div class="mock-panel"><span>Reports</span><strong>2</strong><p>JSON + HTML</p></div>
                <div class="mock-panel mock-panel--wide"><span>Review Notes</span><p>Discovery, false-positive gates, Auth/BOLA readiness, and recommended next steps.</p></div>
                <div class="mock-panel"><span>License</span><p>Admin-created keys, activation status, and device reset workflow.</p></div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container stats-strip">
        <div class="stat-card"><span class="icon-badge">S</span><div><strong>10k+</strong><span>Discovery signals reviewed</span></div></div>
        <div class="stat-card"><span class="icon-badge">P</span><div><strong>500+</strong><span>Parameters mapped</span></div></div>
        <div class="stat-card"><span class="icon-badge">R</span><div><strong>&lt;15m</strong><span>Rapid triage workflow</span></div></div>
        <div class="stat-card"><span class="icon-badge">C</span><div><strong>99%</strong><span>Client-ready clarity goal</span></div></div>
    </div>
</section>

<section class="section">
    <div class="container split-grid">
        <div>
            <p class="eyebrow">Why SentinelHunter</p>
            <h2>SentinelHunter vs. <span class="text-red">the rest.</span></h2>
            <p>Built for authorized security review and release-controlled scanner access rather than noisy one-off scans.</p>
            <?= render_button(['label' => 'Request a Demo', 'href' => '/contact.php', 'variant' => 'primary']) ?>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Capability</th><th>SentinelHunter</th><th>Legacy Scanner</th><th>Point Tools</th></tr></thead>
                <tbody>
                    <tr><td>API and JS discovery</td><td>Yes</td><td>Limited</td><td>Partial</td></tr>
                    <tr><td>Auth/BOLA readiness</td><td>Yes</td><td>No</td><td>Limited</td></tr>
                    <tr><td>False-positive gating</td><td>Yes</td><td>Partial</td><td>No</td></tr>
                    <tr><td>Client-ready reports</td><td>Yes</td><td>Partial</td><td>No</td></tr>
                    <tr><td>License-backed access</td><td>Yes</td><td>No</td><td>No</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="section">
    <div class="container cta-band">
        <div>
            <p class="eyebrow">Ready to see SentinelHunter in action?</p>
            <h2>Request a guided <span class="text-red">pilot review.</span></h2>
        </div>
        <?= render_button(['label' => 'Request a Demo', 'href' => '/contact.php', 'variant' => 'primary']) ?>
    </div>
</section>
<?php
echo render_cms_extra_blocks('product', ['hero', (string)($productFeaturesSection['section_key'] ?? '')]);
render_footer();
