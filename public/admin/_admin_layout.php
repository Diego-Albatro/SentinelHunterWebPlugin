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
    <script src="<?= e(asset_url('/assets/js/app.js')) ?>" defer></script>
</head>
<body class="<?= e(theme_body_class()) ?> admin-body">
<header class="admin-header">
    <a class="brand" href="<?= e(site_url('/admin/index.php')) ?>" aria-label="SentinelHunter admin dashboard">
        <span class="brand__mark" aria-hidden="true"></span>
        <span>SentinelHunter Admin</span>
    </a>
    <nav class="admin-nav" aria-label="Admin navigation">
        <a href="<?= e(site_url('/admin/index.php')) ?>" aria-current="<?= current_page() === 'index.php' ? 'page' : 'false' ?>">Dashboard</a>
        <span>Plans</span>
        <span>Customers</span>
        <span>Orders</span>
        <span>Licenses</span>
        <span>Support Messages</span>
        <span>Audit Logs</span>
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

function render_admin_table(string $title, array $headers, array $rows, callable $rowRenderer): void
{
    ?>
<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2><?= e($title) ?></h2>
        <span>Read only</span>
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
