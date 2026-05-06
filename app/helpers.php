<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function site_content(): array
{
    static $content = null;

    if ($content === null) {
        $loaded = require __DIR__ . '/site_content.php';
        $content = is_array($loaded) ? $loaded : [];

        if (!defined('SITE_EDITOR_DISABLE_DB') && is_file(__DIR__ . '/site_editor.php')) {
            require_once __DIR__ . '/site_editor.php';
            if (function_exists('site_editor_public_content')) {
                $content = site_editor_public_content($content);
            }
        }

        if (!defined('SITE_EDITOR_DISABLE_DB') && is_file(__DIR__ . '/theme_builder.php')) {
            require_once __DIR__ . '/theme_builder.php';
            if (function_exists('theme_builder_public_content')) {
                $content = theme_builder_public_content($content);
            }
        }
    }

    return $content;
}

function site_theme(): array
{
    static $theme = null;

    if ($theme === null) {
        $loaded = require __DIR__ . '/theme.php';
        $theme = is_array($loaded) ? $loaded : [];

        if (!defined('SITE_EDITOR_DISABLE_DB') && is_file(__DIR__ . '/site_editor.php')) {
            require_once __DIR__ . '/site_editor.php';
            if (function_exists('site_editor_public_theme')) {
                $theme = site_editor_public_theme($theme);
            }
        }

        if (!defined('SITE_EDITOR_DISABLE_DB') && is_file(__DIR__ . '/theme_builder.php')) {
            require_once __DIR__ . '/theme_builder.php';
            if (function_exists('theme_builder_public_theme')) {
                $theme = theme_builder_public_theme($theme);
            }
        }
    }

    return $theme;
}

function editable_section(string $pageSlug, string $sectionKey): ?array
{
    if (defined('SITE_EDITOR_DISABLE_DB') || !is_file(__DIR__ . '/site_editor.php')) {
        return null;
    }

    require_once __DIR__ . '/site_editor.php';

    return function_exists('cms_get_section') ? cms_get_section($pageSlug, $sectionKey) : null;
}

function editable_section_value(?array $section, string $key, mixed $fallback): mixed
{
    if (!is_file(__DIR__ . '/site_editor.php')) {
        return $fallback;
    }

    require_once __DIR__ . '/site_editor.php';

    return function_exists('cms_section_value') ? cms_section_value($section, $key, $fallback) : $fallback;
}

function render_editable_section_image(?array $section, string $class = 'cms-section-image'): string
{
    if ($section === null) {
        return '';
    }

    $path = trim((string)($section['image_path'] ?? ''));
    if ($path === '') {
        $path = trim((string)($section['background_image'] ?? ''));
    }

    if ($path === '') {
        return '';
    }

    if (is_file(__DIR__ . '/site_editor.php')) {
        require_once __DIR__ . '/site_editor.php';
        if (function_exists('site_editor_normalize_public_media_path')) {
            $path = site_editor_normalize_public_media_path($path);
        }
    }

    if ($path === '') {
        return '';
    }

    return '<img class="' . e($class) . '" src="' . e(asset_url($path)) . '" alt="">';
}

function render_cms_extra_blocks(string $pageSlug, array $skipSectionKeys = []): string
{
    if (defined('SITE_EDITOR_DISABLE_DB') || !is_file(__DIR__ . '/site_editor.php') || !is_file(__DIR__ . '/block_library.php')) {
        return '';
    }

    require_once __DIR__ . '/site_editor.php';
    require_once __DIR__ . '/block_library.php';

    return function_exists('render_cms_page_extra_blocks') ? render_cms_page_extra_blocks($pageSlug, $skipSectionKeys) : '';
}

function current_public_page_slug(): string
{
    return match (current_page()) {
        'index.php' => 'home',
        'product.php' => 'product',
        'pricing.php' => 'pricing',
        'pilot-review.php' => 'pilot_review',
        'docs.php' => 'docs',
        'contact.php' => 'contact',
        'login.php' => 'login',
        'register.php' => 'register',
        'dashboard.php' => 'dashboard',
        default => '',
    };
}

function theme_body_class(): string
{
    $theme = site_theme();
    $bodyClass = (string)($theme['body_class'] ?? 'theme-neon-sentinel');
    $glowClass = (string)($theme['glow_class'] ?? 'glow-strong');

    return trim($bodyClass . ' ' . $glowClass);
}

function is_post_request(): bool
{
    return strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
}

function redirect_to(string $path): void
{
    if (!headers_sent()) {
        header('Location: ' . link_url($path), true, 302);
    }

    exit;
}

function client_ip_address(): string
{
    $candidates = [
        $_SERVER['HTTP_CF_CONNECTING_IP'] ?? null,
        $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ];

    foreach ($candidates as $candidate) {
        if (!is_string($candidate) || trim($candidate) === '') {
            continue;
        }

        $ip = trim(explode(',', $candidate)[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }

    return '0.0.0.0';
}

function user_agent_string(): string
{
    return substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
}

function hash_value(string $value): string
{
    return hash('sha256', $value);
}

function site_url(string $path = ''): string
{
    $config = sh_config();
    $path = '/' . ltrim($path, '/');
    $basePath = $config['app_base_path'];

    if ($basePath === '' && PHP_SAPI === 'cli-server') {
        $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '');
        if (str_starts_with($scriptName, '/public/')) {
            $basePath = '/public';
        }
    }

    return $basePath . $path;
}

function asset_url(string $path): string
{
    return sh_config()['app_base_path'] . '/' . ltrim($path, '/');
}

function current_page(): string
{
    return basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
}

function nav_link(string $href, string $label, string $page): string
{
    $active = current_page() === $page ? ' aria-current="page"' : '';

    return '<a class="nav-link" href="' . e(site_url($href)) . '"' . $active . '>' . e($label) . '</a>';
}

function link_url(string $href): string
{
    if (
        str_starts_with($href, '#') ||
        str_starts_with($href, 'http://') ||
        str_starts_with($href, 'https://') ||
        str_starts_with($href, 'mailto:') ||
        str_starts_with($href, 'tel:')
    ) {
        return $href;
    }

    return site_url($href);
}

function render_button(array $button, string $extraClass = ''): string
{
    $label = (string)($button['label'] ?? 'Learn More');
    $href = (string)($button['href'] ?? '/index.php');
    $variant = preg_replace('/[^a-z0-9_-]/i', '', (string)($button['variant'] ?? 'secondary'));
    $variant = $variant !== '' ? $variant : 'secondary';
    $class = trim('btn btn-' . $variant . ' button button--' . $variant . ' ' . $extraClass);

    return '<a class="' . e($class) . '" href="' . e(link_url($href)) . '">' . e($label) . '</a>';
}

function render_button_group(array $buttons, string $class = 'button-row'): string
{
    $html = '<div class="' . e($class) . '">';
    foreach ($buttons as $button) {
        if (is_array($button)) {
            $html .= render_button($button);
        }
    }
    $html .= '</div>';

    return $html;
}

function render_header(string $title, string $description = ''): void
{
    $config = sh_config();
    $content = site_content();
    $site = $content['site'] ?? [];
    $siteName = (string)($site['name'] ?? $config['app_name']);
    $logoText = (string)($site['logo_text'] ?? $siteName);
    $tagline = (string)($site['tagline'] ?? 'SentinelHunter security review website.');
    $navCtaText = (string)($site['nav_cta_text'] ?? 'Get Started');
    $navCtaUrl = (string)($site['nav_cta_url'] ?? '/pilot-review.php');
    $navigation = $content['navigation'] ?? [];
    $fullTitle = $title === 'Home' ? $siteName : $title . ' | ' . $siteName;
    $description = $description !== '' ? $description : $tagline;

    if (!defined('SITE_EDITOR_DISABLE_DB') && is_file(__DIR__ . '/site_editor.php')) {
        require_once __DIR__ . '/site_editor.php';
        $slug = current_public_page_slug();
        $cmsPage = $slug !== '' && function_exists('cms_get_page_by_slug') ? cms_get_page_by_slug($slug) : null;
        if (is_array($cmsPage)) {
            $metaTitle = trim((string)($cmsPage['meta_title'] ?? ''));
            $pageTitle = trim((string)($cmsPage['title'] ?? ''));
            $metaDescription = trim((string)($cmsPage['meta_description'] ?? ''));
            if ($metaTitle !== '') {
                $fullTitle = $metaTitle;
            } elseif ($pageTitle !== '') {
                $fullTitle = $pageTitle === 'Home' ? $siteName : $pageTitle . ' | ' . $siteName;
            }
            if ($metaDescription !== '') {
                $description = $metaDescription;
            }
        }
    }
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($description) ?>">
    <title><?= e($fullTitle) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('/assets/css/style.css')) ?>">
    <?php if (is_file(__DIR__ . '/theme_builder.php')): ?>
        <?php require_once __DIR__ . '/theme_builder.php'; ?>
        <?php if (function_exists('render_theme_builder_css')): ?>
            <?= render_theme_builder_css() ?>
        <?php endif; ?>
    <?php endif; ?>
    <script src="<?= e(asset_url('/assets/js/app.js')) ?>" defer></script>
</head>
<body class="<?= e(theme_body_class()) ?>">
<header class="site-header">
    <div class="container site-header__inner">
        <a class="brand" href="<?= e(site_url('/index.php')) ?>" aria-label="<?= e($siteName) ?> home">
            <span class="brand__mark" aria-hidden="true"></span>
            <span><?= e($logoText) ?></span>
        </a>
        <button class="nav-toggle" type="button" aria-controls="primary-nav" aria-expanded="false" aria-label="Toggle navigation">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <nav id="primary-nav" class="site-nav" aria-label="Primary navigation">
            <?php foreach ($navigation as $item): ?>
                <?php if (is_array($item)): ?>
                    <?= nav_link((string)($item['href'] ?? '#'), (string)($item['label'] ?? 'Link'), (string)($item['page'] ?? '')) ?>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (function_exists('is_logged_in') && is_logged_in()): ?>
                <?= nav_link('/dashboard.php', 'Dashboard', 'dashboard.php') ?>
                <?= nav_link('/logout.php', 'Logout', 'logout.php') ?>
            <?php else: ?>
                <?= nav_link('/login.php', 'Login', 'login.php') ?>
            <?php endif; ?>
            <a class="btn btn-primary site-nav__cta" href="<?= e(link_url($navCtaUrl)) ?>"><?= e($navCtaText) ?></a>
        </nav>
    </div>
</header>
<main class="site-main">
    <?php
}

function render_footer(): void
{
    $content = site_content();
    $siteName = (string)($content['site']['name'] ?? 'SentinelHunter');
    $logoText = (string)($content['site']['logo_text'] ?? $siteName);
    $footer = $content['footer'] ?? [];
    $footerTagline = (string)($footer['tagline'] ?? 'License-backed security scanner, authorized pilot security review, and client-ready vulnerability reporting.');
    $footerCtaText = (string)($footer['cta_text'] ?? 'Request Review');
    $footerCtaUrl = (string)($footer['cta_url'] ?? '/pilot-review.php');
    $footerDisclaimer = (string)($footer['disclaimer'] ?? 'Authorized security review only.');
    $copyrightText = (string)($footer['copyright_text'] ?? $siteName . '. Authorized security review only.');
    ?>
</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand" href="<?= e(site_url('/index.php')) ?>">
                <span class="brand__mark" aria-hidden="true"></span>
                <span><?= e($logoText) ?></span>
            </a>
            <p><?= e($footerTagline) ?></p>
            <p><a class="card-link" href="<?= e(link_url($footerCtaUrl)) ?>"><?= e($footerCtaText) ?> -></a></p>
        </div>
        <div>
            <h3>Platform</h3>
            <a href="<?= e(site_url('/product.php')) ?>">Product</a>
            <a href="<?= e(site_url('/pricing.php')) ?>">Pricing</a>
            <a href="<?= e(site_url('/pilot-review.php')) ?>">Pilot Review</a>
        </div>
        <div>
            <h3>Resources</h3>
            <a href="<?= e(site_url('/docs.php')) ?>">Docs</a>
            <a href="<?= e(site_url('/contact.php')) ?>">Support</a>
            <a href="<?= e(site_url('/login.php')) ?>">License Portal</a>
        </div>
        <div>
            <h3>Company</h3>
            <a href="<?= e(site_url('/contact.php')) ?>">Contact</a>
            <a href="<?= e(site_url('/pilot-review.php')) ?>">Request Review</a>
            <a href="<?= e(site_url('/docs.php')) ?>">Security Notes</a>
        </div>
        <div>
            <h3>Legal</h3>
            <a href="<?= e(site_url('/docs.php')) ?>">Authorized Use</a>
            <a href="<?= e(site_url('/docs.php')) ?>">Privacy</a>
            <a href="<?= e(site_url('/docs.php')) ?>">Terms</a>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= e((string)date('Y')) ?> <?= e($copyrightText) ?></span>
        <span><?= e($footerDisclaimer) ?></span>
        <span class="status-dot">System Status: Operational</span>
    </div>
</footer>
</body>
</html>
    <?php
}
