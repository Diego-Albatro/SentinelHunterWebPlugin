<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/site_editor.php';
require_once __DIR__ . '/../../app/media_library.php';
require_once __DIR__ . '/../../app/media_manager.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$id = (int)($_GET['id'] ?? 0);
$asset = media_manager_safe_asset(media_manager_asset($id));
$usage = $asset !== null ? media_manager_asset_usage($id) : [];

render_admin_header('Media Usage');
?>
<section class="admin-hero">
    <p class="eyebrow">Media Manager</p>
    <h1>Media Usage</h1>
    <p>Find where an uploaded image path appears in sections, block JSON, and theme settings.</p>
</section>

<?php if ($asset === null): ?>
    <div class="alert alert--error" role="alert">Media asset was not found.</div>
<?php else: ?>
<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2><?= e((string)($asset['title'] ?: $asset['original_name'])) ?></h2>
        <a class="button button--ghost" href="<?= e(site_url('/admin/media.php')) ?>">Back to Media</a>
    </div>
    <div class="media-usage-summary">
        <img class="admin-media-thumb" src="<?= e(asset_url((string)$asset['file_path'])) ?>" alt="<?= e((string)($asset['alt_text'] ?: 'Uploaded image')) ?>">
        <div>
            <p><code><?= e((string)$asset['file_path']) ?></code></p>
            <p><?= e((string)count($usage)) ?> reference(s) found.</p>
        </div>
    </div>
    <?php if ($usage === []): ?>
        <p>No section or theme references were found for this media path.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>Type</th>
                    <th>Location</th>
                    <th>Source</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($usage as $item): ?>
                    <tr>
                        <td><?= e((string)($item['type'] ?? 'usage')) ?></td>
                        <td><?= e((string)($item['label'] ?? '')) ?></td>
                        <td><?= e((string)($item['source'] ?? '')) ?></td>
                        <td>
                            <?php if (($item['type'] ?? '') === 'section' && !empty($item['section_id'])): ?>
                                <a class="button button--ghost" href="<?= e(site_url('/admin/site-editor-section.php?id=' . (int)$item['section_id'])) ?>">Edit Section</a>
                            <?php elseif (($item['type'] ?? '') === 'theme_setting'): ?>
                                <a class="button button--ghost" href="<?= e(site_url('/admin/theme-builder.php')) ?>">Theme Builder</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php
render_admin_footer();
