<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/builder_pro_admin.php';

require_admin_login();

$slug = builder_pro_normalize_slug((string)($_GET['page'] ?? 'home'));
$load = builder_pro_admin_load_page($slug);
$pageData = is_array($load['page'] ?? null) ? $load['page'] : builder_pro_page_for_slug($slug, builder_pro_load_sample_page());
$jsonText = json_encode($pageData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$jsonText = is_string($jsonText) ? $jsonText : '{}';
$csrfToken = csrf_token();
$pageOptions = builder_pro_admin_page_slugs();
$pageTitle = (string)($pageData['page']['title'] ?? 'Builder page');
$pageStatus = (string)($pageData['page']['status'] ?? 'draft');
$sampleWarning = (string)($load['warning'] ?? '');
$storageState = (string)($load['storage_state'] ?? ($sampleWarning !== '' ? 'sample_mode' : 'storage_ready'));
$sourceLabel = (string)($load['source_label'] ?? builder_pro_page_source_label($pageData, $storageState));
$initialStatus = match ($storageState) {
    'storage_ready' => $sourceLabel !== '' ? $sourceLabel : 'Storage Ready',
    'missing_record' => 'Missing Builder Page (Missing Page Record)',
    'sample_mode' => 'Sample Mode - builder_pages table is not installed',
    'storage_error' => 'Storage Error',
    default => 'Saved',
};
$initialStatusState = match ($storageState) {
    'storage_ready' => 'saved',
    'missing_record' => 'missing',
    'sample_mode' => 'sample',
    'storage_error' => 'error',
    default => 'saved',
};
$apiUrl = site_url('/admin/builder-pro-api.php');
$previewUrl = site_url('/admin/builder-pro-preview.php?page=' . rawurlencode($slug));

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Robots-Tag: noindex, nofollow');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>SentinelBuilder Pro | SentinelHunter Admin</title>
    <link rel="stylesheet" href="<?= e(asset_url('/assets/css/builder-pro.css')) ?>">
    <script src="<?= e(asset_url('/assets/js/builder-pro.js')) ?>" defer></script>
</head>
<body>
<section
    class="sbp-admin-shell"
    data-builder-pro-shell
    data-sbp-admin-shell
    data-device="desktop"
    data-bp-page="<?= e($slug) ?>"
    data-bp-api-url="<?= e($apiUrl) ?>"
    data-bp-preview-url="<?= e($previewUrl) ?>"
    data-bp-csrf="<?= e($csrfToken) ?>"
    data-bp-storage-state="<?= e($storageState) ?>"
    data-bp-source-label="<?= e($sourceLabel) ?>"
>
    <header class="sbp-topbar" data-bp-topbar data-sbp-topbar>
        <div class="sbp-brand">
            <span class="sbp-brand-mark" aria-hidden="true"></span>
            <span class="sbp-brand-text">
                <strong>SentinelBuilder Pro</strong>
                <span><?= e($pageTitle) ?></span>
            </span>
            <span class="sbp-status-badge" data-bp-status data-state="<?= e($initialStatusState) ?>"><?= e($initialStatus) ?></span>
        </div>

        <div class="sbp-toolbar-center">
            <select class="sbp-select" data-bp-page-select aria-label="Select Builder Pro page">
                <?php foreach ($pageOptions as $optionSlug => $label): ?>
                    <option value="<?= e($optionSlug) ?>" <?= $optionSlug === $slug ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="sbp-page-title"><?= e($pageStatus) ?> / <?= e($slug) ?></span>
            <div class="sbp-device-controls" data-bp-device-controls aria-label="Device preview controls">
                <button class="sbp-device-button is-active" type="button" data-bp-device="desktop" aria-label="Desktop preview">Desktop</button>
                <button class="sbp-device-button" type="button" data-bp-device="tablet" aria-label="Tablet preview">Tablet</button>
                <button class="sbp-device-button" type="button" data-bp-device="mobile" aria-label="Mobile preview">Mobile</button>
            </div>
        </div>

        <div class="sbp-toolbar-actions">
            <button class="sbp-button" type="button" data-bp-validate>Validate JSON</button>
            <button class="sbp-button" type="button" data-bp-refresh>Refresh Preview</button>
            <button class="sbp-button sbp-button-primary" type="button" data-bp-save>Save Element</button>
            <a class="sbp-button" href="<?= e($previewUrl) ?>" target="_blank" rel="noopener" data-bp-open-preview>Open Preview</a>
            <a class="sbp-button" href="<?= e(site_url('/admin/index.php')) ?>" data-bp-back-admin>Back to Admin</a>
        </div>
    </header>

    <div class="sbp-workspace">
        <aside class="sbp-sidebar" data-bp-sidebar data-sbp-sidebar>
            <div class="sbp-sidebar-tabs" role="tablist" aria-label="Builder Pro sidebar">
                <button class="sbp-tab-button" type="button" data-bp-tab-button="elements" aria-selected="true">Elements</button>
                <button class="sbp-tab-button" type="button" data-bp-tab-button="content" aria-selected="false">Content</button>
                <button class="sbp-tab-button" type="button" data-bp-tab-button="style" aria-selected="false">Style</button>
                <button class="sbp-tab-button" type="button" data-bp-tab-button="media" aria-selected="false">Media</button>
                <button class="sbp-tab-button" type="button" data-bp-tab-button="advanced" aria-selected="false">Advanced</button>
                <button class="sbp-tab-button" type="button" data-bp-tab-button="navigator" aria-selected="false">Navigator</button>
                <button class="sbp-tab-button" type="button" data-bp-tab-button="json" aria-selected="false">JSON</button>
            </div>

            <div class="sbp-tab-panel is-active" data-bp-tab="elements" data-sbp-tab="elements">
                <div class="sbp-panel-title">
                    <h2>Elements</h2>
                    <span class="sbp-mini-badge">Palette</span>
                </div>
                <?php if ($sampleWarning !== ''): ?>
                    <div class="sbp-message sbp-message-warning" data-bp-warning><?= e($sampleWarning) ?></div>
                <?php endif; ?>
                <p class="sbp-help">Drag a widget onto the selected parent target, or click a card to add it to the selected parent.</p>
                <div class="sbp-selected-drop-zone" data-bp-selected-drop-zone>
                    <strong>Selected parent</strong>
                    <span>Drop a widget here to insert it into the selected section, container, column, or page content.</span>
                </div>
                <div class="sbp-widget-palette" data-bp-elements-palette>
                    <?php foreach (['Section', 'Container', 'Grid', 'Column', 'Heading', 'Text', 'Image', 'Button', 'Feature Grid', 'Pricing', 'FAQ', 'CTA', 'Code Snippet'] as $widgetLabel): ?>
                        <?php $widgetType = strtolower(str_replace(' ', '_', $widgetLabel)); ?>
                        <button class="sbp-widget-card" type="button" draggable="true" data-bp-widget-card="<?= e($widgetType) ?>" data-sbp-widget-type="<?= e($widgetType) ?>" data-sbp-widget-label="<?= e($widgetLabel) ?>" data-bp-add-widget="<?= e($widgetType) ?>">
                            <span aria-hidden="true"><?= e(substr($widgetLabel, 0, 1)) ?></span>
                            <strong><?= e($widgetLabel) ?></strong>
                            <small>Drag or click to add</small>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="sbp-tab-panel" data-bp-tab="navigator" data-sbp-tab="navigator">
                <span data-bp-tab="structure" hidden></span>
                <div class="sbp-panel-title">
                    <h2>Navigator</h2>
                    <span class="sbp-mini-badge">Layers</span>
                </div>
                <p class="sbp-help">Use this as a layer panel when the canvas selection is hard to reach.</p>
                <div class="sbp-tree" data-bp-tree></div>
            </div>

            <div class="sbp-tab-panel" data-bp-tab="content" data-sbp-tab="content">
                <div class="sbp-panel-title">
                    <h2>Content</h2>
                    <span class="sbp-mini-badge">Inspector</span>
                </div>
                <div class="sbp-inspector">
                    <div class="sbp-selected-card">
                        <strong data-bp-selected-label>No element selected.</strong>
                        <span data-bp-selected-meta>Click the canvas or select from Navigator to edit content.</span>
                    </div>
                    <div class="sbp-selected-actions" data-bp-selected-actions>
                        <button class="sbp-button sbp-button-danger" type="button" data-bp-delete-node disabled>Delete Block</button>
                        <small>Deletes the selected page-content block after validation. Global header/footer blocks are protected.</small>
                    </div>
                    <div class="sbp-message" data-bp-inspector-empty>This element can be edited in Advanced JSON for now.</div>
                    <div class="sbp-field"><label>Name</label><input class="sbp-input" data-bp-field="name" type="text"></div>
                    <div class="sbp-field"><label>Text</label><textarea class="sbp-textarea" data-bp-field="settings.content.text"></textarea></div>
                    <div class="sbp-field"><label>Tagline</label><input class="sbp-input" data-bp-field="settings.content.tagline" type="text"></div>
                    <div class="sbp-field"><label>Link URL</label><input class="sbp-input" data-bp-field="settings.content.url" type="text"></div>
                    <div class="sbp-field"><label>Button Text</label><input class="sbp-input" data-bp-field="settings.content.button_text" type="text"></div>
                    <div class="sbp-field"><label>Button URL</label><input class="sbp-input" data-bp-field="settings.content.button_url" type="text"></div>
                    <div class="sbp-field"><label>Plan Name</label><input class="sbp-input" data-bp-field="settings.content.name" type="text"></div>
                    <div class="sbp-field"><label>Price</label><input class="sbp-input" data-bp-field="settings.content.price" type="text"></div>
                    <div class="sbp-field" data-bp-code-field hidden><label>Code Label</label><input class="sbp-input" data-bp-field="settings.content.label" type="text"></div>
                    <div class="sbp-field" data-bp-code-field hidden><label>Code Text</label><textarea class="sbp-textarea" data-bp-field="settings.content.code"></textarea></div>
                    <div class="sbp-image-control" data-bp-image-controls hidden>
                        <strong>Image Preview</strong>
                        <div class="sbp-image-preview" data-bp-selected-image-preview>
                            <span>Choose image</span>
                        </div>
                        <div class="sbp-image-actions">
                            <button class="sbp-button" type="button" data-bp-open-media-picker data-bp-media-mode="image">Choose from Media Library</button>
                            <button class="sbp-button" type="button" data-bp-upload-trigger>Upload Image</button>
                            <button class="sbp-button" type="button" data-bp-clear-image>Clear Image</button>
                        </div>
                        <input type="file" data-bp-upload-input accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" hidden>
                        <small>Use the media library or upload a JPG, PNG, or WebP image. The raw path below is kept read-only for verification.</small>
                    </div>
                    <div class="sbp-field"><label>Image Path</label><input class="sbp-input" data-bp-field="settings.content.image_path" type="text" readonly></div>
                    <div class="sbp-field"><label>Alt Text</label><input class="sbp-input" data-bp-field="settings.content.alt_text" type="text"></div>
                    <div class="sbp-field"><label>Image Link URL</label><input class="sbp-input" data-bp-field="settings.content.link_url" type="text"></div>
                    <div class="sbp-field"><label>Dynamic Tag</label><input class="sbp-input" data-bp-field="settings.content.dynamic_tag" type="text" placeholder="site.name"></div>
                    <button class="sbp-button sbp-button-primary" type="button" data-bp-save-node>Save Selected Element</button>
                </div>
            </div>

            <div class="sbp-tab-panel" data-bp-tab="style" data-sbp-tab="style">
                <div class="sbp-panel-title">
                    <h2>Style</h2>
                    <span class="sbp-mini-badge">Safe CSS</span>
                </div>
                <p class="sbp-help">Only allowlisted Builder-Pro style values are accepted by the validator.</p>
                <div class="sbp-inspector">
                    <div class="sbp-style-context" data-bp-style-context>
                        <strong>Responsive mode</strong>
                        <span>Desktop edits base styles. Tablet and Mobile write responsive overrides.</span>
                    </div>
                    <div class="sbp-message" data-bp-style-empty hidden>This element has limited style controls for now.</div>
                    <section class="sbp-style-group" data-bp-style-group="typography">
                        <h3>Typography</h3>
                        <div class="sbp-control-grid">
                            <div class="sbp-field"><label>Font Size</label><input class="sbp-input" data-bp-field="settings.style.typography.size" data-bp-style-control type="text" placeholder="42px"></div>
                            <div class="sbp-field"><label>Font Weight</label><select class="sbp-select" data-bp-field="settings.style.typography.weight" data-bp-style-control><option value=""></option><option>300</option><option>400</option><option>500</option><option>600</option><option>700</option><option>800</option><option>900</option></select></div>
                            <div class="sbp-field"><label>Line Height</label><input class="sbp-input" data-bp-field="settings.style.typography.line_height" data-bp-style-control type="text" placeholder="1.2"></div>
                            <div class="sbp-field"><label>Letter Spacing</label><input class="sbp-input" data-bp-field="settings.style.typography.letter_spacing" data-bp-style-control type="text" placeholder="0px"></div>
                            <div class="sbp-field"><label>Text Align</label><select class="sbp-select" data-bp-field="settings.style.text_align" data-bp-style-control><option value=""></option><option>left</option><option>center</option><option>right</option></select></div>
                            <div class="sbp-field"><label>Text Transform</label><select class="sbp-select" data-bp-field="settings.style.text_transform" data-bp-style-control><option value=""></option><option>none</option><option>uppercase</option><option>lowercase</option><option>capitalize</option></select></div>
                            <div class="sbp-field"><label>Text Color</label><input class="sbp-input" data-bp-field="settings.style.color" data-bp-style-control type="text" placeholder="#ffffff"></div>
                        </div>
                    </section>
                    <section class="sbp-style-group" data-bp-style-group="color">
                        <h3>Color</h3>
                        <div class="sbp-field"><label>Background Color</label><input class="sbp-input" data-bp-field="settings.style.background_color" data-bp-style-control type="text" placeholder="#050505"></div>
                    </section>
                    <section class="sbp-style-group" data-bp-style-group="layout">
                        <h3>Layout</h3>
                        <div class="sbp-control-grid">
                            <div class="sbp-field"><label>Display</label><select class="sbp-select" data-bp-field="settings.style.display" data-bp-style-control><option value=""></option><option>block</option><option>inline-block</option><option>flex</option><option>grid</option><option>none</option></select></div>
                            <div class="sbp-field"><label>Flex Direction</label><select class="sbp-select" data-bp-field="settings.style.flex_direction" data-bp-style-control><option value=""></option><option>row</option><option>column</option><option>row-reverse</option><option>column-reverse</option></select></div>
                            <div class="sbp-field"><label>Justify Content</label><select class="sbp-select" data-bp-field="settings.style.justify_content" data-bp-style-control><option value=""></option><option>flex-start</option><option>center</option><option>flex-end</option><option>space-between</option><option>space-around</option><option>space-evenly</option></select></div>
                            <div class="sbp-field"><label>Align Items</label><select class="sbp-select" data-bp-field="settings.style.align_items" data-bp-style-control><option value=""></option><option>stretch</option><option>flex-start</option><option>center</option><option>flex-end</option><option>baseline</option></select></div>
                            <div class="sbp-field"><label>Gap</label><input class="sbp-input" data-bp-field="settings.style.gap" data-bp-style-control type="text" placeholder="24px"></div>
                            <div class="sbp-field"><label>Width</label><input class="sbp-input" data-bp-field="settings.style.width" data-bp-style-control type="text" placeholder="100%"></div>
                            <div class="sbp-field"><label>Max Width</label><input class="sbp-input" data-bp-field="settings.style.max_width" data-bp-style-control type="text" placeholder="640px"></div>
                            <div class="sbp-field"><label>Height</label><input class="sbp-input" data-bp-field="settings.style.height" data-bp-style-control type="text" placeholder="auto"></div>
                            <div class="sbp-field"><label>Object Fit</label><select class="sbp-select" data-bp-field="settings.style.object_fit" data-bp-style-control><option value=""></option><option>cover</option><option>contain</option><option>fill</option><option>none</option><option>scale-down</option></select></div>
                        </div>
                    </section>
                    <section class="sbp-style-group" data-bp-style-group="spacing">
                        <h3>Spacing</h3>
                        <div class="sbp-side-grid">
                            <div class="sbp-field"><label>Margin Top</label><input class="sbp-input" data-bp-field="settings.advanced.margin.top" data-bp-style-control type="text" placeholder="0px"></div>
                            <div class="sbp-field"><label>Margin Right</label><input class="sbp-input" data-bp-field="settings.advanced.margin.right" data-bp-style-control type="text" placeholder="auto"></div>
                            <div class="sbp-field"><label>Margin Bottom</label><input class="sbp-input" data-bp-field="settings.advanced.margin.bottom" data-bp-style-control type="text" placeholder="0px"></div>
                            <div class="sbp-field"><label>Margin Left</label><input class="sbp-input" data-bp-field="settings.advanced.margin.left" data-bp-style-control type="text" placeholder="auto"></div>
                            <div class="sbp-field"><label>Padding Top</label><input class="sbp-input" data-bp-field="settings.advanced.padding.top" data-bp-style-control type="text" placeholder="24px"></div>
                            <div class="sbp-field"><label>Padding Right</label><input class="sbp-input" data-bp-field="settings.advanced.padding.right" data-bp-style-control type="text" placeholder="24px"></div>
                            <div class="sbp-field"><label>Padding Bottom</label><input class="sbp-input" data-bp-field="settings.advanced.padding.bottom" data-bp-style-control type="text" placeholder="24px"></div>
                            <div class="sbp-field"><label>Padding Left</label><input class="sbp-input" data-bp-field="settings.advanced.padding.left" data-bp-style-control type="text" placeholder="24px"></div>
                        </div>
                    </section>
                    <div class="sbp-background-control" data-bp-background-controls hidden>
                        <div class="sbp-image-actions">
                            <button class="sbp-button" type="button" data-bp-open-media-picker data-bp-media-mode="background">Choose Background Image</button>
                            <button class="sbp-button" type="button" data-bp-clear-background>Clear Background</button>
                        </div>
                        <small>Applies media to the selected section, container, column, or page-content background.</small>
                    </div>
                    <div class="sbp-field"><label>Background Image</label><input class="sbp-input" data-bp-field="settings.style.background_image" data-bp-style-control type="text" placeholder="/uploads/example.webp"></div>
                    <div class="sbp-field"><label>Background Size</label><input class="sbp-input" data-bp-field="settings.style.background_size" data-bp-style-control type="text" placeholder="cover"></div>
                    <div class="sbp-field"><label>Background Position</label><input class="sbp-input" data-bp-field="settings.style.background_position" data-bp-style-control type="text" placeholder="center center"></div>
                    <div class="sbp-field"><label>Background Repeat</label><select class="sbp-select" data-bp-field="settings.style.background_repeat" data-bp-style-control><option value=""></option><option>no-repeat</option><option>repeat</option><option>repeat-x</option><option>repeat-y</option></select></div>
                    <section class="sbp-style-group" data-bp-style-group="border">
                        <h3>Border</h3>
                        <div class="sbp-control-grid">
                            <div class="sbp-field"><label>Border Width</label><input class="sbp-input" data-bp-field="settings.style.border.width" data-bp-style-control type="text" placeholder="1px"></div>
                            <div class="sbp-field"><label>Border Style</label><select class="sbp-select" data-bp-field="settings.style.border.style" data-bp-style-control><option value=""></option><option>solid</option><option>dashed</option><option>dotted</option><option>none</option></select></div>
                            <div class="sbp-field"><label>Border Color</label><input class="sbp-input" data-bp-field="settings.style.border.color" data-bp-style-control type="text" placeholder="#ffffff"></div>
                            <div class="sbp-field"><label>Radius</label><input class="sbp-input" data-bp-field="settings.style.radius" data-bp-style-control type="text" placeholder="14px"></div>
                            <div class="sbp-field"><label>Border Radius</label><input class="sbp-input" data-bp-field="settings.style.border_radius" data-bp-style-control type="text" placeholder="14px"></div>
                            <div class="sbp-field"><label>Shadow</label><select class="sbp-select" data-bp-field="settings.style.shadow.preset" data-bp-style-control><option value=""></option><option>none</option><option>soft</option><option>medium</option><option>glow</option><option>red_glow</option></select></div>
                        </div>
                    </section>
                    <button class="sbp-button sbp-button-primary" type="button" data-bp-save-node>Save Selected Element</button>
                </div>
            </div>

            <div class="sbp-tab-panel" data-bp-tab="media" data-sbp-tab="media">
                <div class="sbp-panel-title">
                    <h2>Media</h2>
                    <span class="sbp-mini-badge">Uploads</span>
                </div>
                <p class="sbp-help">Select uploaded media for image widgets or section/container backgrounds.</p>
                <div class="sbp-message" data-bp-media-message>Loading media library...</div>
                <div class="sbp-media-grid" data-bp-media-list></div>
                <button class="sbp-button sbp-button-primary" type="button" data-bp-save-node>Save Selected Element</button>
            </div>

            <div class="sbp-tab-panel" data-bp-tab="advanced" data-sbp-tab="advanced">
                <div class="sbp-panel-title">
                    <h2>Advanced</h2>
                    <span class="sbp-mini-badge">Metadata</span>
                </div>
                <div class="sbp-inspector">
                    <div class="sbp-field"><label>Anchor ID</label><input class="sbp-input" data-bp-field="settings.advanced.anchor_id" type="text"></div>
                    <div class="sbp-field"><label>Custom Classes</label><input class="sbp-input" data-bp-field="settings.advanced.custom_classes" type="text" placeholder="container hero"></div>
                    <div class="sbp-field"><label>Z Index</label><input class="sbp-input" data-bp-field="settings.advanced.z_index" type="text"></div>
                    <div class="sbp-field"><label>Visibility</label><textarea class="sbp-textarea" data-bp-field="settings.advanced.visibility" placeholder='{"mobile": true}'></textarea></div>
                    <div class="sbp-field"><label>Responsive Summary</label><textarea class="sbp-textarea" data-bp-responsive readonly></textarea></div>
                </div>
            </div>

            <div class="sbp-tab-panel" data-bp-tab="json" data-sbp-tab="json">
                <div class="sbp-panel-title">
                    <h2>Advanced JSON</h2>
                    <span class="sbp-mini-badge">Raw</span>
                </div>
                <p class="sbp-help">Use this when editing the schema directly. Validate before saving; unsafe JSON will be rejected.</p>
                <div class="sbp-inspector">
                    <textarea class="sbp-textarea sbp-json-editor" data-bp-json spellcheck="false"><?= e($jsonText) ?></textarea>
                    <button class="sbp-button" type="button" data-bp-validate-json-panel>Validate JSON</button>
                    <button class="sbp-button" type="button" data-bp-reset-sample>Reset Sample</button>
                </div>
            </div>
        </aside>

        <main class="sbp-canvas" data-bp-preview-pane data-sbp-preview-canvas>
            <div class="sbp-canvasbar">
                <div class="sbp-canvas-title">
                    <strong><?= e($pageTitle) ?></strong>
                    <span class="sbp-mini-badge" data-bp-preview-note>Desktop preview</span>
                </div>
                <span class="sbp-mini-badge" data-bp-storage-state-label><?= e($initialStatus) ?></span>
            </div>
            <div class="sbp-preview-stage">
                <div class="sbp-device-frame" data-bp-preview-shell>
                    <iframe class="sbp-preview-frame" title="SentinelBuilder Pro preview" data-bp-preview-frame sandbox="allow-same-origin allow-scripts" src="<?= e($previewUrl) ?>"></iframe>
                </div>
            </div>
        </main>
    </div>
</section>
<div class="sbp-media-picker" data-bp-media-picker hidden aria-hidden="true" role="dialog" aria-modal="true" aria-label="Builder Pro media picker">
    <div class="sbp-media-picker-panel">
        <div class="sbp-media-picker-header">
            <div>
                <h2>Choose Image</h2>
                <p data-bp-media-picker-context>Select an uploaded image for the current element.</p>
            </div>
            <button class="sbp-button" type="button" data-bp-media-picker-close>Close</button>
        </div>
        <input class="sbp-input sbp-media-search" type="search" data-bp-media-search placeholder="Search uploads">
        <div class="sbp-message" data-bp-media-picker-message>Loading media library...</div>
        <div class="sbp-media-picker-grid" data-bp-media-picker-grid></div>
    </div>
</div>
</body>
</html>
