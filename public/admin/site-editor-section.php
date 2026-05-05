<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/site_editor.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];
$saved = (string)($_GET['saved'] ?? '') === '1';
$section = cms_tables_available() ? site_editor_admin_section_by_id($id) : null;

if (!cms_tables_available()) {
    $errors[] = 'CMS tables are missing. Import database/phase_cms1_schema.sql first.';
} elseif ($section === null) {
    http_response_code(404);
    $errors[] = 'Editable section was not found.';
}

if (is_post_request() && $section !== null) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        [$validationErrors, $data] = site_editor_validate_section_input($_POST);
        $errors = array_merge($errors, $validationErrors);

        if ($errors === []) {
            try {
                site_editor_update_section((int)$section['id'], $data, (int)$admin['id']);
                redirect_to('/admin/site-editor-section.php?id=' . (int)$section['id'] . '&saved=1');
            } catch (Throwable $exception) {
                error_log('CMS section update failed: ' . $exception->getMessage());
                $errors[] = 'Section could not be saved.';
            }
        }

        $section = site_editor_admin_section_by_id((int)$section['id']);
    }
}

render_admin_header('Edit Section');
?>
<section class="admin-hero">
    <p class="eyebrow">Website Editor</p>
    <h1><?= e((string)($section['title'] ?? 'Edit Section')) ?></h1>
    <p>Edit section copy, buttons, media paths, and JSON-backed cards.</p>
</section>

<?php if ($saved): ?>
    <div class="alert alert--success" role="status">Section changes saved.</div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Section editor notice.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($section !== null): ?>
<section class="admin-panel">
    <div class="admin-panel__heading">
        <h2><?= e($section['page_title']) ?> / <?= e($section['section_key']) ?></h2>
        <span><?= e($section['section_type']) ?></span>
    </div>
    <form class="admin-form" method="post" action="<?= e(site_url('/admin/site-editor-section.php?id=' . (int)$section['id'])) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e((string)$section['id']) ?>">

        <div class="admin-form-grid">
            <label>
                <span>Eyebrow</span>
                <input type="text" name="eyebrow" value="<?= e((string)($section['eyebrow'] ?? '')) ?>" maxlength="255">
            </label>
            <label>
                <span>Title</span>
                <input type="text" name="title" value="<?= e((string)($section['title'] ?? '')) ?>" maxlength="255">
            </label>
            <label>
                <span>Highlight text</span>
                <input type="text" name="highlight_text" value="<?= e((string)($section['highlight_text'] ?? '')) ?>" maxlength="255">
            </label>
            <label>
                <span>Sort order</span>
                <input type="number" name="sort_order" value="<?= e((string)$section['sort_order']) ?>" step="1">
            </label>
            <label>
                <span>Image path</span>
                <input type="text" name="image_path" value="<?= e((string)($section['image_path'] ?? '')) ?>" maxlength="500" placeholder="/uploads/pages/image.webp">
            </label>
            <label>
                <span>Background image</span>
                <input type="text" name="background_image" value="<?= e((string)($section['background_image'] ?? '')) ?>" maxlength="500" placeholder="/uploads/backgrounds/image.webp">
            </label>
            <label>
                <span>Primary button text</span>
                <input type="text" name="button_primary_text" value="<?= e((string)($section['button_primary_text'] ?? '')) ?>" maxlength="255">
            </label>
            <label>
                <span>Primary button URL</span>
                <input type="text" name="button_primary_url" value="<?= e((string)($section['button_primary_url'] ?? '')) ?>" maxlength="500">
            </label>
            <label>
                <span>Secondary button text</span>
                <input type="text" name="button_secondary_text" value="<?= e((string)($section['button_secondary_text'] ?? '')) ?>" maxlength="255">
            </label>
            <label>
                <span>Secondary button URL</span>
                <input type="text" name="button_secondary_url" value="<?= e((string)($section['button_secondary_url'] ?? '')) ?>" maxlength="500">
            </label>
            <label>
                <span>Status</span>
                <span class="checkbox-row">
                    <input type="checkbox" name="is_enabled" value="1" <?= (int)$section['is_enabled'] === 1 ? 'checked' : '' ?>>
                    <span>Enabled</span>
                </span>
            </label>
        </div>

        <label>
            <span>Subtitle</span>
            <textarea name="subtitle" rows="4"><?= e((string)($section['subtitle'] ?? '')) ?></textarea>
        </label>
        <label>
            <span>Body</span>
            <textarea name="body" rows="6"><?= e((string)($section['body'] ?? '')) ?></textarea>
        </label>
        <label>
            <span>Content JSON</span>
            <textarea name="content_json" rows="14" spellcheck="false"><?= e((string)($section['content_json'] ?? '')) ?></textarea>
        </label>
        <p class="form-note">Content JSON supports cards, stats, FAQ rows, signals, includes, and other structured content. Invalid JSON is rejected.</p>

        <div class="admin-actions">
            <button class="button button--primary" type="submit">Save Section</button>
            <a class="button button--ghost" href="<?= e(site_url('/admin/site-editor-page.php?page=' . urlencode((string)$section['page_slug']))) ?>">Back to Page</a>
        </div>
    </form>
</section>
<?php endif; ?>
<?php
render_admin_footer();
