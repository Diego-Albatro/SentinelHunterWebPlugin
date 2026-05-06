<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

require_login();

$user = current_user();
$summary = ['orders' => [], 'pilot_requests' => []];
$dashboardError = '';
$dashboardHero = editable_section('dashboard', 'hero');
$dashboardEyebrow = (string)editable_section_value($dashboardHero, 'eyebrow', 'Customer dashboard');
$dashboardSubtitle = (string)editable_section_value($dashboardHero, 'subtitle', (string)$user['email']);

try {
    $summary = customer_dashboard_summary((int)$user['id']);
} catch (Throwable $exception) {
    error_log('Dashboard summary failed: ' . $exception->getMessage());
    $dashboardError = 'Dashboard records are temporarily unavailable.';
}

render_header('Dashboard', 'SentinelHunter customer dashboard.');
?>
<section class="hero<?= e(cms_preview_section_classes($dashboardHero)) ?>"<?= cms_preview_section_attrs($dashboardHero) ?>>
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="eyebrow"><?= e($dashboardEyebrow) ?></p>
            <h1>Welcome, <?= e($user['full_name']) ?>.</h1>
            <p><?= e($dashboardSubtitle) ?></p>
            <p class="form-note"><?= e($user['email']) ?></p>
            <?= render_button_group([
                ['label' => 'Start Pilot Review', 'href' => '/pilot-review.php', 'variant' => 'primary'],
                ['label' => 'View Pricing', 'href' => '/pricing.php', 'variant' => 'secondary'],
            ], 'button-row') ?>
        </div>
        <div class="dashboard-mock">
            <div class="dashboard-mock__brand"><span class="brand__mark" aria-hidden="true"></span> Customer Portal</div>
            <div class="mock-main">
                <div class="mock-panel"><span>Pilot Requests</span><strong><?= e((string)count($summary['pilot_requests'])) ?></strong></div>
                <div class="mock-panel"><span>Orders</span><strong><?= e((string)count($summary['orders'])) ?></strong></div>
                <div class="mock-panel"><span>Status</span><p>Manual review workflow</p></div>
            </div>
        </div>
    </div>
    <?= cms_admin_preview_edit_link($dashboardHero) ?>
</section>

<?php if ($dashboardError !== ''): ?>
    <div class="container"><div class="alert alert--error" role="alert"><?= e($dashboardError) ?></div></div>
<?php endif; ?>

<section class="section section-tight">
<div class="container dashboard-grid">
    <article class="glass-card dashboard-card">
        <h2>Pilot review requests</h2>
        <?php if ($summary['pilot_requests'] === []): ?>
            <p>No pilot review requests yet.</p>
            <?= render_button(['label' => 'Book / Request Review', 'href' => '/pilot-review.php', 'variant' => 'primary']) ?>
        <?php else: ?>
            <div class="record-list">
                <?php foreach ($summary['pilot_requests'] as $request): ?>
                    <div class="record-item">
                        <strong><?= e($request['target_url']) ?></strong>
                        <span>Status: <?= e($request['status']) ?></span>
                        <span>Requested: <?= e($request['created_at']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
    <article class="glass-card dashboard-card">
        <h2>Manual-review orders</h2>
        <?php if ($summary['orders'] === []): ?>
            <p>No manual-review orders yet.</p>
        <?php else: ?>
            <div class="record-list">
                <?php foreach ($summary['orders'] as $order): ?>
                    <div class="record-item">
                        <strong><?= e($order['plan_name'] ?? 'Manual review') ?></strong>
                        <span>Status: <?= e($order['status']) ?></span>
                        <span>Created: <?= e($order['created_at']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
</div>
</section>
<?php
echo render_cms_extra_blocks('dashboard', ['hero']);
render_footer();
