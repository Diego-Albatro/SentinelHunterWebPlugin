<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/theme_builder.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$admin = current_admin();
$errors = [];
$saved = (string)($_GET['saved'] ?? '') === '1';
$reset = (string)($_GET['reset'] ?? '');

if (is_post_request()) {
    if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'The form session expired. Please refresh and try again.';
    } else {
        try {
            if (isset($_POST['reset_group'])) {
                $errors = theme_builder_reset_group((string)$_POST['reset_group'], (int)$admin['id']);
                if ($errors === []) {
                    redirect_to('/admin/theme-builder.php?reset=' . urlencode((string)$_POST['reset_group']));
                }
            } else {
                $errors = theme_builder_save_settings($_POST, (int)$admin['id']);
                if ($errors === []) {
                    redirect_to('/admin/theme-builder.php?saved=1');
                }
            }
        } catch (Throwable $exception) {
            error_log('Theme builder save failed: ' . $exception->getMessage());
            $errors[] = 'Theme settings could not be saved.';
        }
    }
}

$definitions = theme_builder_grouped_definitions();
$groupLabels = theme_builder_group_labels();
$settings = theme_builder_settings();
if ($errors !== [] && is_post_request()) {
    foreach (theme_builder_definitions() as $key => $definition) {
        if (isset($_POST[$key])) {
            $settings[$key] = (string)$_POST[$key];
        }
    }
}

render_admin_header('Theme Builder');
?>
<section class="admin-hero builder-hero">
    <div>
        <p class="eyebrow">Global Theme Builder</p>
        <h1>Brand and Style Controls</h1>
        <p>Edit SentinelHunter brand text, CTA copy, colors, shapes, layout choices, and footer content from the database.</p>
    </div>
    <div class="admin-actions">
        <a class="button button--ghost" href="<?= e(site_url('/admin/site-builder.php?page=home')) ?>">Site Builder</a>
        <a class="button button--ghost" href="<?= e(site_url('/admin/site-revisions.php?entity_type=theme_group')) ?>">Revisions</a>
        <a class="button button--primary" href="<?= e(site_url('/index.php')) ?>" target="_blank" rel="noopener">Open Site</a>
    </div>
</section>

<?php if ($saved): ?>
    <div class="alert alert--success" role="status">Theme settings saved.</div>
<?php endif; ?>

<?php if ($reset !== ''): ?>
    <div class="alert alert--success" role="status">Theme group reset to defaults: <?= e($reset) ?>.</div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <strong>Theme settings were not saved.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form class="theme-builder-form" method="post" action="<?= e(site_url('/admin/theme-builder.php')) ?>">
    <?= csrf_field() ?>
    <div class="theme-builder-grid">
        <?php foreach ($definitions as $group => $fields): ?>
            <section class="admin-panel theme-builder-card">
                <div class="admin-panel__heading">
                    <h2><?= e($groupLabels[$group] ?? ucwords(str_replace('_', ' ', $group))) ?></h2>
                    <button class="button button--ghost" type="submit" name="reset_group" value="<?= e($group) ?>">Reset Group</button>
                </div>
                <div class="admin-form-grid theme-builder-fields">
                    <?php foreach ($fields as $key => $definition): ?>
                        <?php
                        $type = (string)($definition['type'] ?? 'text');
                        $value = (string)($settings[$key] ?? $definition['default'] ?? '');
                        $label = (string)($definition['label'] ?? $key);
                        ?>
                        <label class="theme-builder-field">
                            <span><?= e($label) ?></span>
                            <?php if ($type === 'textarea'): ?>
                                <textarea name="<?= e($key) ?>" rows="3"><?= e($value) ?></textarea>
                            <?php elseif ($type === 'choice'): ?>
                                <select name="<?= e($key) ?>">
                                    <?php foreach (($definition['choices'] ?? []) as $choiceValue => $choiceLabel): ?>
                                        <option value="<?= e((string)$choiceValue) ?>" <?= (string)$choiceValue === $value ? 'selected' : '' ?>><?= e((string)$choiceLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php elseif ($type === 'color'): ?>
                                <div class="theme-color-row">
                                    <input type="color" value="<?= e(theme_builder_validate_color($value) !== '' ? theme_builder_validate_color($value) : (string)$definition['default']) ?>" data-theme-color-picker="<?= e($key) ?>">
                                    <input type="text" name="<?= e($key) ?>" value="<?= e($value) ?>" maxlength="7" data-theme-color-text="<?= e($key) ?>">
                                </div>
                            <?php else: ?>
                                <input type="text" name="<?= e($key) ?>" value="<?= e($value) ?>">
                            <?php endif; ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
    <section class="admin-panel theme-builder-save">
        <div>
            <h2>Apply Global Theme</h2>
            <p>Only known settings are saved. Colors, URLs, radii, shadows, font choices, and layout choices are validated before writing to the database.</p>
        </div>
        <div class="admin-actions">
            <button class="button button--primary" type="submit">Save Theme Settings</button>
            <a class="button button--ghost" href="<?= e(site_url('/admin/site-preview.php?page=home&cms_preview=1')) ?>" target="_blank" rel="noopener">Preview Home</a>
        </div>
    </section>
</form>
<?php
render_admin_footer();
