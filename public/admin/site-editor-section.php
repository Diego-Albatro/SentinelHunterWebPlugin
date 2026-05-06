<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/site_editor.php';
require_once __DIR__ . '/../../app/site_builder.php';
require_once __DIR__ . '/../../app/block_library.php';
require_once __DIR__ . '/../../app/media_library.php';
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
        [$jsonErrors, $contentJson] = site_builder_content_json_for_section($section, $_POST);
        $postData = $_POST;
        if ($jsonErrors === []) {
            $postData['content_json'] = $contentJson ?? '';
        }

        [$validationErrors, $data] = site_editor_validate_section_input($postData);
        $errors = array_merge($errors, $validationErrors);
        $errors = array_merge($errors, $jsonErrors);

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

$mediaAssets = [];
if (cms_tables_available()) {
    try {
        $mediaAssets = media_assets_all();
    } catch (Throwable $exception) {
        error_log('CMS media picker load failed: ' . $exception->getMessage());
    }
}

function admin_media_picker(string $name, string $label, ?string $value, array $mediaAssets): void
{
    $value = (string)($value ?? '');
    ?>
    <div class="media-picker-control">
        <label>
            <span><?= e($label) ?></span>
            <input type="text" name="<?= e($name) ?>" value="<?= e($value) ?>" maxlength="500" placeholder="/uploads/pages/image.webp" data-media-path-input="<?= e($name) ?>">
        </label>
        <label>
            <span><?= e($label) ?> picker</span>
            <select data-media-picker="<?= e($name) ?>">
                <option value="">Choose active uploaded image...</option>
                <?php foreach ($mediaAssets as $asset): ?>
                    <?php
                    $title = trim((string)($asset['title'] ?? ''));
                    $alt = trim((string)($asset['alt_text'] ?? ''));
                    $labelText = trim(($title !== '' ? $title : (string)$asset['original_name']) . ' / ' . (string)($asset['category'] ?? 'misc') . ($alt !== '' ? ' / ' . $alt : ''));
                    ?>
                    <option value="<?= e($asset['file_path']) ?>" data-asset-url="<?= e(asset_url((string)$asset['file_path'])) ?>" <?= $value === (string)$asset['file_path'] ? 'selected' : '' ?>>
                        <?= e($labelText) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="media-picker-preview" data-media-picker-preview="<?= e($name) ?>" <?= $value === '' ? 'hidden' : '' ?>>
            <img src="<?= e($value !== '' ? asset_url($value) : '') ?>" alt="">
        </div>
    </div>
    <?php
}

function builder_section_json(array $section): array
{
    $json = cms_decode_content_json($section, []);

    return is_array($json) ? $json : [];
}

function builder_rows(array $json, array $keys): array
{
    foreach ($keys as $key) {
        if (isset($json[$key]) && is_array($json[$key])) {
            return $json[$key];
        }
    }

    return [];
}

function builder_textarea_lines(mixed $value): string
{
    if (is_array($value)) {
        return implode("\n", array_map('strval', $value));
    }

    return (string)$value;
}

function builder_render_card_rows(array $rows): void
{
    if ($rows === []) {
        $rows = [['icon' => '+', 'title' => '', 'body' => '', 'link_text' => '', 'link_url' => '']];
    }
    ?>
    <div class="builder-repeater" data-builder-repeater="cards">
        <div class="builder-repeater__head"><h3>Cards</h3><button class="button button--ghost" type="button" data-builder-add-row>Add Card</button></div>
        <?php foreach ($rows as $row): ?>
            <div class="builder-repeater-row" data-builder-row>
                <button class="builder-row-remove" type="button" data-builder-remove-row aria-label="Remove row">x</button>
                <div class="admin-form-grid">
                    <label><span>Icon</span><input type="text" data-field="icon" value="<?= e((string)($row['icon'] ?? '+')) ?>"></label>
                    <label><span>Title</span><input type="text" data-field="title" value="<?= e((string)($row['title'] ?? '')) ?>"></label>
                    <label><span>Link text</span><input type="text" data-field="link_text" value="<?= e((string)($row['link_text'] ?? '')) ?>"></label>
                    <label><span>Link URL</span><input type="text" data-field="link_url" value="<?= e((string)($row['link_url'] ?? '')) ?>"></label>
                </div>
                <label><span>Body</span><textarea data-field="body" rows="3"><?= e((string)($row['body'] ?? $row['text'] ?? '')) ?></textarea></label>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}

function builder_render_stats_rows(array $rows): void
{
    if ($rows === []) {
        $rows = [['icon' => 'S', 'value' => '', 'label' => '', 'description' => '']];
    }
    ?>
    <div class="builder-repeater" data-builder-repeater="stats">
        <div class="builder-repeater__head"><h3>Stats</h3><button class="button button--ghost" type="button" data-builder-add-row>Add Stat</button></div>
        <?php foreach ($rows as $row): ?>
            <div class="builder-repeater-row" data-builder-row>
                <button class="builder-row-remove" type="button" data-builder-remove-row aria-label="Remove row">x</button>
                <div class="admin-form-grid">
                    <label><span>Icon</span><input type="text" data-field="icon" value="<?= e((string)($row['icon'] ?? '')) ?>"></label>
                    <label><span>Value</span><input type="text" data-field="value" value="<?= e((string)($row['value'] ?? '')) ?>"></label>
                    <label><span>Label</span><input type="text" data-field="label" value="<?= e((string)($row['label'] ?? '')) ?>"></label>
                    <label><span>Description</span><input type="text" data-field="description" value="<?= e((string)($row['description'] ?? '')) ?>"></label>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}

function builder_render_faq_rows(array $rows): void
{
    if ($rows === []) {
        $rows = [['question' => '', 'answer' => '']];
    }
    ?>
    <div class="builder-repeater" data-builder-repeater="faq">
        <div class="builder-repeater__head"><h3>FAQ Items</h3><button class="button button--ghost" type="button" data-builder-add-row>Add FAQ</button></div>
        <?php foreach ($rows as $row): ?>
            <div class="builder-repeater-row" data-builder-row>
                <button class="builder-row-remove" type="button" data-builder-remove-row aria-label="Remove row">x</button>
                <label><span>Question</span><input type="text" data-field="question" value="<?= e((string)($row['question'] ?? '')) ?>"></label>
                <label><span>Answer</span><textarea data-field="answer" rows="3"><?= e((string)($row['answer'] ?? '')) ?></textarea></label>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}

function builder_render_timeline_rows(array $rows): void
{
    if ($rows === []) {
        $rows = [['icon' => '1', 'step' => '', 'title' => '', 'body' => '']];
    }
    ?>
    <div class="builder-repeater" data-builder-repeater="timeline">
        <div class="builder-repeater__head"><h3>Timeline Items</h3><button class="button button--ghost" type="button" data-builder-add-row>Add Step</button></div>
        <?php foreach ($rows as $row): ?>
            <div class="builder-repeater-row" data-builder-row>
                <button class="builder-row-remove" type="button" data-builder-remove-row aria-label="Remove row">x</button>
                <div class="admin-form-grid">
                    <label><span>Icon</span><input type="text" data-field="icon" value="<?= e((string)($row['icon'] ?? '')) ?>"></label>
                    <label><span>Step / day</span><input type="text" data-field="step" value="<?= e((string)($row['step'] ?? '')) ?>"></label>
                    <label><span>Title</span><input type="text" data-field="title" value="<?= e((string)($row['title'] ?? '')) ?>"></label>
                </div>
                <label><span>Body</span><textarea data-field="body" rows="3"><?= e((string)($row['body'] ?? '')) ?></textarea></label>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}

function builder_render_pricing_rows(array $rows): void
{
    if ($rows === []) {
        $rows = [['name' => '', 'subtitle' => '', 'price' => '', 'billing_note' => '', 'badge' => '', 'features' => [], 'button_text' => '', 'button_url' => '']];
    }
    ?>
    <div class="builder-repeater" data-builder-repeater="pricing_cards">
        <div class="builder-repeater__head"><h3>Pricing Cards</h3><button class="button button--ghost" type="button" data-builder-add-row>Add Price Card</button></div>
        <?php foreach ($rows as $row): ?>
            <div class="builder-repeater-row" data-builder-row>
                <button class="builder-row-remove" type="button" data-builder-remove-row aria-label="Remove row">x</button>
                <div class="admin-form-grid">
                    <label><span>Name</span><input type="text" data-field="name" value="<?= e((string)($row['name'] ?? $row['label'] ?? '')) ?>"></label>
                    <label><span>Subtitle</span><input type="text" data-field="subtitle" value="<?= e((string)($row['subtitle'] ?? '')) ?>"></label>
                    <label><span>Price</span><input type="text" data-field="price" value="<?= e((string)($row['price'] ?? '')) ?>"></label>
                    <label><span>Billing note</span><input type="text" data-field="billing_note" value="<?= e((string)($row['billing_note'] ?? $row['note'] ?? '')) ?>"></label>
                    <label><span>Badge</span><input type="text" data-field="badge" value="<?= e((string)($row['badge'] ?? '')) ?>"></label>
                    <label><span>Button text</span><input type="text" data-field="button_text" value="<?= e((string)($row['button_text'] ?? $row['cta']['label'] ?? '')) ?>"></label>
                    <label><span>Button URL</span><input type="text" data-field="button_url" value="<?= e((string)($row['button_url'] ?? $row['cta']['href'] ?? '')) ?>"></label>
                </div>
                <label><span>Features, one per line</span><textarea data-field="features" rows="5"><?= e(builder_textarea_lines($row['features'] ?? [])) ?></textarea></label>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}

function builder_render_dashboard_rows(array $rows): void
{
    if ($rows === []) {
        $rows = [['label' => '', 'value' => '', 'description' => '']];
    }
    ?>
    <div class="builder-repeater" data-builder-repeater="panels">
        <div class="builder-repeater__head"><h3>Dashboard Panels</h3><button class="button button--ghost" type="button" data-builder-add-row>Add Panel</button></div>
        <?php foreach ($rows as $row): ?>
            <div class="builder-repeater-row" data-builder-row>
                <button class="builder-row-remove" type="button" data-builder-remove-row aria-label="Remove row">x</button>
                <div class="admin-form-grid">
                    <label><span>Label</span><input type="text" data-field="label" value="<?= e((string)($row['label'] ?? '')) ?>"></label>
                    <label><span>Value</span><input type="text" data-field="value" value="<?= e((string)($row['value'] ?? '')) ?>"></label>
                </div>
                <label><span>Description</span><textarea data-field="description" rows="3"><?= e((string)($row['description'] ?? '')) ?></textarea></label>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}

function builder_render_repeater_controls(): void
{
    ?>
    <div class="builder-row-actions">
        <button class="button button--ghost" type="button" data-builder-move-row="up">Up</button>
        <button class="button button--ghost" type="button" data-builder-move-row="down">Down</button>
        <button class="builder-row-remove" type="button" data-builder-remove-row aria-label="Remove row">x</button>
    </div>
    <?php
}

function builder_render_generic_rows(string $group, string $title, array $rows, array $fields, array $defaultRow = []): void
{
    if ($rows === []) {
        $rows = [$defaultRow !== [] ? $defaultRow : array_fill_keys(array_column($fields, 'key'), '')];
    }
    ?>
    <div class="builder-repeater" data-builder-repeater="<?= e($group) ?>">
        <div class="builder-repeater__head"><h3><?= e($title) ?></h3><button class="button button--ghost" type="button" data-builder-add-row>Add Row</button></div>
        <?php foreach ($rows as $row): ?>
            <?php if (!is_array($row)) { continue; } ?>
            <div class="builder-repeater-row" data-builder-row>
                <?php builder_render_repeater_controls(); ?>
                <div class="admin-form-grid">
                    <?php foreach ($fields as $field): ?>
                        <?php
                        $key = (string)$field['key'];
                        $label = (string)($field['label'] ?? $key);
                        $type = (string)($field['type'] ?? 'text');
                        $value = $type === 'lines'
                            ? builder_textarea_lines($row[$key] ?? [])
                            : (string)($row[$key] ?? '');
                        ?>
                        <label>
                            <span><?= e($label) ?></span>
                            <?php if ($type === 'textarea' || $type === 'lines'): ?>
                                <textarea data-field="<?= e($key) ?>" rows="<?= e((string)($field['rows'] ?? 3)) ?>"><?= e($value) ?></textarea>
                            <?php elseif ($type === 'select'): ?>
                                <select data-field="<?= e($key) ?>">
                                    <?php foreach ((array)($field['options'] ?? []) as $optionValue => $optionLabel): ?>
                                        <option value="<?= e((string)$optionValue) ?>" <?= (string)$optionValue === $value ? 'selected' : '' ?>><?= e((string)$optionLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <input type="text" data-field="<?= e($key) ?>" value="<?= e($value) ?>">
                            <?php endif; ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}

function builder_render_code_snippet_panel(array $json): void
{
    $snippet = [
        'label' => (string)($json['label'] ?? 'Code snippet'),
        'language' => (string)($json['language'] ?? 'text'),
        'code' => (string)($json['code'] ?? ''),
        'copy_label' => (string)($json['copy_label'] ?? 'Copy'),
    ];
    ?>
    <div class="builder-repeater">
        <h3>Code Snippet</h3>
        <div class="admin-form-grid">
            <label><span>Label</span><input type="text" name="code_snippet[label]" value="<?= e($snippet['label']) ?>"></label>
            <label><span>Language label</span><input type="text" name="code_snippet[language]" value="<?= e($snippet['language']) ?>"></label>
            <label><span>Copy button label</span><input type="text" name="code_snippet[copy_label]" value="<?= e($snippet['copy_label']) ?>"></label>
        </div>
        <label><span>Escaped code text</span><textarea name="code_snippet[code]" rows="10" spellcheck="false"><?= e($snippet['code']) ?></textarea></label>
        <p class="form-note">Code snippets are rendered with HTML escaping and are never executed.</p>
    </div>
    <?php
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
            <?php admin_media_picker('image_path', 'Image path', $section['image_path'] ?? null, $mediaAssets); ?>
            <?php admin_media_picker('background_image', 'Background image', $section['background_image'] ?? null, $mediaAssets); ?>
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

        <?php $sectionJson = builder_section_json($section); ?>
        <section class="builder-structured-editor">
            <div class="admin-panel__heading">
                <h2>Structured Blocks</h2>
                <span><?= e(site_builder_section_type_label((string)$section['section_type'])) ?></span>
            </div>
            <?php
            $type = (string)$section['section_type'];
            $isPricingCards = $type === 'pricing_cards' || ($type === 'cards' && (string)$section['page_slug'] === 'pricing');
            $isCardGrid = in_array($type, ['feature_grid', 'docs_blocks', 'contact_cards'], true) || ($type === 'cards' && !$isPricingCards);
            if ($type === 'hero_split') {
                builder_render_generic_rows('trust_badges', 'Trust Badges', builder_rows($sectionJson, ['trust_badges', 'badges']), [
                    ['key' => 'icon', 'label' => 'Icon'],
                    ['key' => 'label', 'label' => 'Label'],
                    ['key' => 'body', 'label' => 'Body', 'type' => 'textarea'],
                ], ['icon' => 'SH', 'label' => '', 'body' => '']);
                builder_render_generic_rows('stats', 'Mini Stats', builder_rows($sectionJson, ['stats']), [
                    ['key' => 'value', 'label' => 'Value'],
                    ['key' => 'label', 'label' => 'Label'],
                    ['key' => 'description', 'label' => 'Description'],
                ], ['value' => '', 'label' => '', 'description' => '']);
            } elseif ($type === 'security_feature_grid') {
                builder_render_generic_rows('cards', 'Security Feature Cards', builder_rows($sectionJson, ['cards', 'features', 'items']), [
                    ['key' => 'icon', 'label' => 'Icon'],
                    ['key' => 'title', 'label' => 'Title'],
                    ['key' => 'severity', 'label' => 'Severity / tag'],
                    ['key' => 'link_text', 'label' => 'Link text'],
                    ['key' => 'link_url', 'label' => 'Link URL'],
                    ['key' => 'body', 'label' => 'Body', 'type' => 'textarea'],
                ], ['icon' => '+', 'title' => '', 'severity' => '', 'link_text' => '', 'link_url' => '', 'body' => '']);
            } elseif ($type === 'pricing_matrix') {
                builder_render_generic_rows('pricing_matrix', 'Pricing Matrix Cards', builder_rows($sectionJson, ['cards', 'pricing_cards', 'items']), [
                    ['key' => 'name', 'label' => 'Name'],
                    ['key' => 'subtitle', 'label' => 'Subtitle'],
                    ['key' => 'price', 'label' => 'Price'],
                    ['key' => 'billing_note', 'label' => 'Billing note'],
                    ['key' => 'badge', 'label' => 'Badge'],
                    ['key' => 'highlighted', 'label' => 'Highlighted', 'type' => 'select', 'options' => ['0' => 'No', '1' => 'Yes']],
                    ['key' => 'button_text', 'label' => 'Button text'],
                    ['key' => 'button_url', 'label' => 'Button URL'],
                    ['key' => 'features', 'label' => 'Features, one per line', 'type' => 'lines', 'rows' => 5],
                ], ['name' => '', 'subtitle' => '', 'price' => '', 'billing_note' => '', 'badge' => '', 'highlighted' => '0', 'button_text' => '', 'button_url' => '', 'features' => []]);
            } elseif ($type === 'faq_accordion') {
                builder_render_generic_rows('faq_advanced', 'FAQ Items', builder_rows($sectionJson, ['items', 'faq']), [
                    ['key' => 'question', 'label' => 'Question'],
                    ['key' => 'category', 'label' => 'Category'],
                    ['key' => 'answer', 'label' => 'Answer', 'type' => 'textarea'],
                ], ['question' => '', 'category' => '', 'answer' => '']);
            } elseif ($type === 'process_timeline') {
                builder_render_generic_rows('process_timeline', 'Process Timeline Items', builder_rows($sectionJson, ['items', 'timeline']), [
                    ['key' => 'icon', 'label' => 'Icon'],
                    ['key' => 'step', 'label' => 'Step / day'],
                    ['key' => 'title', 'label' => 'Title'],
                    ['key' => 'duration', 'label' => 'Duration'],
                    ['key' => 'status', 'label' => 'Status'],
                    ['key' => 'body', 'label' => 'Body', 'type' => 'textarea'],
                ], ['icon' => '1', 'step' => '', 'title' => '', 'duration' => '', 'status' => '', 'body' => '']);
            } elseif ($type === 'testimonial_cards') {
                builder_render_generic_rows('testimonials', 'Testimonials', builder_rows($sectionJson, ['testimonials', 'items']), [
                    ['key' => 'quote', 'label' => 'Quote', 'type' => 'textarea'],
                    ['key' => 'name', 'label' => 'Name'],
                    ['key' => 'role', 'label' => 'Role / company'],
                    ['key' => 'rating', 'label' => 'Rating'],
                    ['key' => 'image', 'label' => 'Avatar image path'],
                ], ['quote' => '', 'name' => '', 'role' => '', 'rating' => '', 'image' => '']);
            } elseif ($type === 'metrics_dashboard') {
                builder_render_generic_rows('metrics', 'Dashboard Metrics', builder_rows($sectionJson, ['panels', 'stats', 'items']), [
                    ['key' => 'value', 'label' => 'Metric value'],
                    ['key' => 'label', 'label' => 'Label'],
                    ['key' => 'trend', 'label' => 'Trend'],
                    ['key' => 'description', 'label' => 'Description', 'type' => 'textarea'],
                ], ['value' => '', 'label' => '', 'trend' => '', 'description' => '']);
            } elseif ($type === 'docs_resource_grid') {
                builder_render_generic_rows('docs_resources', 'Docs Resource Cards', builder_rows($sectionJson, ['cards', 'blocks', 'items']), [
                    ['key' => 'title', 'label' => 'Title'],
                    ['key' => 'category', 'label' => 'Category'],
                    ['key' => 'link_text', 'label' => 'Link text'],
                    ['key' => 'link_url', 'label' => 'Link URL'],
                    ['key' => 'body', 'label' => 'Body', 'type' => 'textarea'],
                ], ['title' => '', 'category' => '', 'link_text' => '', 'link_url' => '', 'body' => '']);
            } elseif ($type === 'contact_cta_panel') {
                $contactCta = is_array($sectionJson['contact_cta'] ?? null) ? $sectionJson['contact_cta'] : $sectionJson;
                ?>
                <label><span>Support note</span><input type="text" name="contact_cta[support_note]" value="<?= e((string)($contactCta['support_note'] ?? '')) ?>"></label>
                <?php
                builder_render_generic_rows('contact_cards_advanced', 'Contact Cards', builder_rows($sectionJson, ['contact_cards', 'cards', 'items']), [
                    ['key' => 'icon', 'label' => 'Icon'],
                    ['key' => 'title', 'label' => 'Title'],
                    ['key' => 'link_text', 'label' => 'Link text'],
                    ['key' => 'link_url', 'label' => 'Link URL'],
                    ['key' => 'body', 'label' => 'Body', 'type' => 'textarea'],
                ], ['icon' => '@', 'title' => '', 'link_text' => '', 'link_url' => '', 'body' => '']);
            } elseif ($type === 'trust_badge_row') {
                builder_render_generic_rows('trust_badges', 'Trust Badges', builder_rows($sectionJson, ['badges', 'trust_badges']), [
                    ['key' => 'icon', 'label' => 'Icon'],
                    ['key' => 'label', 'label' => 'Label'],
                    ['key' => 'body', 'label' => 'Body', 'type' => 'textarea'],
                ], ['icon' => 'SH', 'label' => '', 'body' => '']);
            } elseif ($type === 'code_snippet_panel') {
                builder_render_code_snippet_panel($sectionJson);
            } elseif ($isCardGrid) {
                builder_render_card_rows(builder_rows($sectionJson, ['cards', 'features', 'blocks', 'items']));
            } elseif ($type === 'stats_strip') {
                builder_render_stats_rows(builder_rows($sectionJson, ['stats', 'items']));
            } elseif ($isPricingCards) {
                builder_render_pricing_rows(builder_rows($sectionJson, ['cards', 'pricing_cards', 'items']));
            } elseif ($type === 'faq') {
                builder_render_faq_rows(builder_rows($sectionJson, ['items', 'faq']));
            } elseif ($type === 'timeline') {
                builder_render_timeline_rows(builder_rows($sectionJson, ['items', 'timeline']));
            } elseif ($type === 'dashboard_mockup') {
                builder_render_dashboard_rows(builder_rows($sectionJson, ['panels', 'items']));
            } elseif ($type === 'comparison_table') {
                ?>
                <div class="builder-repeater">
                    <h3>Comparison Table</h3>
                    <label>
                        <span>Columns separated by |</span>
                        <input type="text" name="table_columns" value="<?= e(implode(' | ', array_map('strval', $sectionJson['columns'] ?? []))) ?>">
                    </label>
                    <label>
                        <span>Highlighted/recommended column</span>
                        <input type="text" name="table_highlighted_column" value="<?= e((string)($sectionJson['highlighted_column'] ?? '')) ?>">
                    </label>
                    <label>
                        <span>Rows, one row per line. Use | between cells.</span>
                        <textarea name="table_rows" rows="8"><?= e(implode("\n", array_map(static fn ($row): string => is_array($row) ? implode(' | ', array_map('strval', $row)) : (string)$row, $sectionJson['rows'] ?? []))) ?></textarea>
                    </label>
                </div>
                <?php
            } else {
                ?>
                <p class="form-note">This section type uses the base text, button, image, and advanced JSON fields.</p>
                <?php
            }
            ?>
        </section>

        <label>
            <span>Advanced JSON</span>
            <textarea name="content_json" rows="14" spellcheck="false"><?= e((string)($section['content_json'] ?? '')) ?></textarea>
        </label>
        <p class="form-note">Structured blocks above save to content_json. Advanced JSON remains available for complex sections and is validated before saving.</p>

        <div class="admin-actions">
            <button class="button button--primary" type="submit">Save Section</button>
            <a class="button button--ghost" href="<?= e(site_url('/admin/site-revisions.php?entity_type=section&page_slug=' . urlencode((string)$section['page_slug']))) ?>">Section Revisions</a>
            <a class="button button--ghost" href="<?= e(site_url('/admin/site-editor-page.php?page=' . urlencode((string)$section['page_slug']))) ?>">Back to Page</a>
        </div>
    </form>
</section>
<?php endif; ?>
<?php
render_admin_footer();
