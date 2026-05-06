<?php
declare(strict_types=1);

function render_admin_header(string $title): void
{
    $admin = current_admin();
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= e($title) ?> | SentinelHunter Admin</title>
    <link rel="stylesheet" href="<?= e(asset_url('/assets/css/style.css')) ?>">
    <?php if (is_file(__DIR__ . '/../../app/theme_builder.php')): ?>
        <?php require_once __DIR__ . '/../../app/theme_builder.php'; ?>
        <?php if (function_exists('render_theme_builder_css')): ?>
            <?= render_theme_builder_css() ?>
        <?php endif; ?>
    <?php endif; ?>
    <script src="<?= e(asset_url('/assets/js/app.js')) ?>" defer></script>
</head>
<body class="<?= e(theme_body_class()) ?> admin-body">
<header class="admin-header">
    <a class="brand" href="<?= e(site_url('/admin/index.php')) ?>" aria-label="SentinelHunter admin dashboard">
        <span class="brand__mark" aria-hidden="true"></span>
        <span>SentinelHunter Admin</span>
    </a>
    <nav class="admin-nav" aria-label="Admin navigation">
        <?= admin_nav_link('/admin/index.php', 'Dashboard', ['index.php']) ?>
        <?= admin_nav_link('/admin/plans.php', 'Plans', ['plans.php', 'plan_edit.php']) ?>
        <?= admin_nav_link('/admin/customers.php', 'Customers', ['customers.php', 'customer_view.php']) ?>
        <?= admin_nav_link('/admin/orders.php', 'Orders', ['orders.php', 'order_view.php']) ?>
        <?= admin_nav_link('/admin/licenses.php', 'Licenses', ['licenses.php', 'license_create.php', 'license_view.php', 'license_activation_view.php']) ?>
        <?= admin_nav_link('/admin/site-builder.php?page=home', 'Site Builder', ['site-builder.php']) ?>
        <?= admin_nav_link('/admin/theme-builder.php', 'Theme Builder', ['theme-builder.php']) ?>
        <?= admin_nav_link('/admin/site-editor.php', 'Website Editor', ['site-editor.php', 'site-editor-page.php', 'site-editor-section.php']) ?>
        <?= admin_nav_link('/admin/site-revisions.php', 'Revisions', ['site-revisions.php', 'site-revision-view.php']) ?>
        <?= admin_nav_link('/admin/media.php', 'Media', ['media.php', 'media_upload.php', 'media-edit.php', 'media-usage.php', 'media-replace.php']) ?>
        <?= admin_nav_link('/admin/pilot-requests.php', 'Pilot Requests', ['pilot-requests.php', 'pilot-request-view.php']) ?>
        <?= admin_nav_link('/admin/messages.php', 'Messages', ['messages.php', 'message_view.php']) ?>
        <?= admin_nav_link('/admin/audit-logs.php', 'Audit Logs', ['audit-logs.php', 'audit-log-view.php']) ?>
    </nav>
    <?php if ($admin !== null): ?>
        <form class="admin-logout-form" method="post" action="<?= e(site_url('/admin/logout.php')) ?>">
            <?= csrf_field() ?>
            <button class="button button--ghost" type="submit">Logout</button>
        </form>
    <?php endif; ?>
</header>
<main class="admin-main">
    <?php
}

function render_admin_footer(): void
{
    ?>
</main>
</body>
</html>
    <?php
}

function admin_nav_link(string $href, string $label, array $pages): string
{
    $active = in_array(current_page(), $pages, true) ? ' aria-current="page"' : '';

    return '<a href="' . e(site_url($href)) . '"' . $active . '>' . e($label) . '</a>';
}

function admin_badge(string $value): string
{
    $status = strtolower(trim($value));
    $class = match ($status) {
        'active', 'paid', 'accepted', 'completed', 'handled', 'contacted' => 'admin-badge admin-badge--active',
        'inactive', 'cancelled', 'refunded', 'rejected', 'revoked', 'expired', 'deactivated', 'reset' => 'admin-badge admin-badge--inactive',
        default => 'admin-badge',
    };

    return '<span class="' . e($class) . '">' . e($value !== '' ? $value : 'unknown') . '</span>';
}

function admin_nullable(mixed $value, string $fallback = '-'): string
{
    $value = is_string($value) ? trim($value) : $value;

    if ($value === null || $value === '') {
        return $fallback;
    }

    return (string)$value;
}

function admin_money(mixed $min, mixed $max): string
{
    if ($min === null && $max === null) {
        return 'Manual';
    }

    if ($min !== null && $max !== null && $min !== $max) {
        return '$' . number_format((float)$min, 2) . '-' . '$' . number_format((float)$max, 2);
    }

    return '$' . number_format((float)($min ?? $max), 2);
}

function render_admin_table(string $title, array $headers, array $rows, callable $rowRenderer, string $label = 'Read only'): void
{
    ?>
<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2><?= e($title) ?></h2>
        <span><?= e($label) ?></span>
    </div>
    <?php if ($rows === []): ?>
        <p>No records yet.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                <tr>
                    <?php foreach ($headers as $header): ?>
                        <th><?= e($header) ?></th>
                    <?php endforeach; ?>
                </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?= $rowRenderer($row) ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
    <?php
}
