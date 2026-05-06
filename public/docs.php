<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$content = site_content();
$docs = $content['docs'];
$docsHeroSection = editable_section('docs', 'hero');
$docsHeroImage = render_editable_section_image($docsHeroSection, 'cms-section-image cms-section-image--hero');
$docsBlocksSection = function_exists('cms_get_section') ? cms_get_section('docs', 'blocks') : null;
$docsHeadlineLines = function_exists('site_editor_headline_lines')
    ? site_editor_headline_lines((string)($docs['headline'] ?? 'Documentation & Developer Guides. Build. Integrate. Secure.'), ['Documentation & Developer Guides.', 'Build. Integrate. Secure.'])
    : ['Documentation & Developer Guides.', 'Build. Integrate. Secure.'];

render_header('Docs', 'SentinelHunter setup and security documentation overview.');
?>
<section class="hero<?= e(cms_preview_section_classes($docsHeroSection)) ?>"<?= cms_preview_section_attrs($docsHeroSection) ?>>
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="eyebrow"><?= e($docs['eyebrow']) ?></p>
            <h1><?= e($docsHeadlineLines[0] ?? 'Documentation & Developer Guides.') ?><br><span class="text-red"><?= e($docsHeadlineLines[1] ?? 'Build. Integrate. Secure.') ?></span></h1>
            <p><?= e($docs['subtitle']) ?></p>
            <div class="search-box" role="search" aria-label="Documentation search preview">
                <span>Search documentation...</span>
                <span class="badge">Static</span>
            </div>
        </div>
        <div class="cyber-visual" aria-hidden="true">
            <?= $docsHeroImage !== '' ? $docsHeroImage : '<div class="cyber-symbol cyber-symbol--lock"></div>' ?>
        </div>
    </div>
    <?= cms_admin_preview_edit_link($docsHeroSection) ?>
</section>

<section class="section section-tight<?= e(cms_preview_section_classes($docsBlocksSection)) ?>"<?= cms_preview_section_attrs($docsBlocksSection) ?>>
    <div class="container docs-shell">
        <aside class="docs-sidebar glass-card" aria-label="Documentation categories">
            <?php foreach ($docs['categories'] as $category): ?>
                <a href="#<?= e(strtolower(str_replace(' ', '-', $category))) ?>"><?= e($category) ?></a>
            <?php endforeach; ?>
            <div class="glass-card docs-help">
                <h3>Need help?</h3>
                <p>Send a scoped support request and we will respond with safe next steps.</p>
                <?= render_button(['label' => 'Contact Support', 'href' => '/contact.php', 'variant' => 'secondary']) ?>
            </div>
        </aside>

        <div class="docs-content">
            <article id="getting-started" class="doc-card">
                <p class="eyebrow">Getting Started</p>
                <h2>Welcome to SentinelHunter</h2>
                <p>Follow the setup path to configure the PHP portal, customer flows, admin license management, and scanner license validation.</p>
                <?= render_button(['label' => 'Start Pilot Review', 'href' => '/pilot-review.php', 'variant' => 'primary']) ?>
            </article>

            <article id="api-reference" class="doc-card code-card">
                <div class="section-heading">
                    <div>
                        <h3>License API example</h3>
                        <p>Machine clients use POST-only JSON. Secrets and raw keys must never be logged.</p>
                    </div>
                    <a class="card-link" href="<?= e(site_url('/contact.php')) ?>">Request API help -></a>
                </div>
                <pre><code>POST /api/license/verify.php
Content-Type: application/json

{
  "license_key": "SH-...masked...",
  "device_fingerprint": "derived-device-fingerprint"
}</code></pre>
            </article>

            <article class="doc-card">
                <h3>Key Documentation Areas</h3>
                <div class="resource-grid">
                    <?php foreach ($docs['blocks'] as $block): ?>
                        <div class="feature-card">
                            <span class="icon-badge">#</span>
                            <h3><?= e($block['title']) ?></h3>
                            <p><?= e($block['text']) ?></p>
                            <a class="card-link" href="<?= e(site_url('/docs.php')) ?>">Learn more -></a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>
        </div>
    </div>
    <?= cms_admin_preview_edit_link($docsBlocksSection) ?>
</section>
<?php
echo render_cms_extra_blocks('docs', ['hero', (string)($docsBlocksSection['section_key'] ?? '')]);
render_footer();
