<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/builder_pro_admin.php';
require_once __DIR__ . '/_admin_layout.php';

require_admin_login();

$slug = builder_pro_normalize_slug((string)($_GET['page'] ?? 'home'));
$load = builder_pro_admin_load_page($slug);
$pageData = is_array($load['page'] ?? null) ? $load['page'] : builder_pro_page_for_slug($slug, builder_pro_load_sample_page());
$render = builder_pro_admin_render_preview($pageData);
$jsonText = json_encode($pageData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$jsonText = is_string($jsonText) ? $jsonText : '{}';
$previewDocument = builder_pro_admin_preview_document((string)($render['html'] ?? ''), (string)($render['css'] ?? ''), 'Builder Pro Preview');
$previewSrcdoc = htmlspecialchars($previewDocument, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$csrfToken = csrf_token();
$pageOptions = builder_pro_admin_page_slugs();

render_admin_header('SentinelBuilder Pro');
?>
<style>
.builder-pro-shell{min-height:calc(100vh - 140px);margin:-18px;border:1px solid rgba(255,255,255,.1);background:#070707;color:#f7f7f7;border-radius:18px;overflow:hidden;box-shadow:0 26px 80px rgba(0,0,0,.45)}
.builder-pro-topbar{height:58px;display:flex;align-items:center;gap:14px;padding:0 16px;border-bottom:1px solid rgba(255,255,255,.1);background:#0d0d0f}
.builder-pro-title{display:flex;flex-direction:column;line-height:1.1;min-width:188px}.builder-pro-title strong{font-size:15px}.builder-pro-title span{color:#98989f;font-size:12px}
.builder-pro-select,.builder-pro-button,.builder-pro-input,.builder-pro-textarea{border:1px solid rgba(255,255,255,.14);background:#151519;color:#fff;border-radius:10px}
.builder-pro-select{height:38px;padding:0 10px}.builder-pro-button{height:38px;padding:0 13px;font-weight:800;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}.builder-pro-button:hover{border-color:rgba(255,37,37,.55)}.builder-pro-button--primary{background:#ff2525;border-color:#ff2525;color:#fff}.builder-pro-button--ghost{background:transparent;color:#ddd}
.builder-pro-status{margin-left:auto;display:inline-flex;align-items:center;height:28px;padding:0 10px;border-radius:999px;border:1px solid rgba(255,255,255,.14);font-size:12px;font-weight:800;color:#a9ffbf;background:rgba(55,190,96,.12)}.builder-pro-status[data-state="unsaved"]{color:#ffd27a;background:rgba(255,180,60,.12)}.builder-pro-status[data-state="error"]{color:#ff9b9b;background:rgba(255,37,37,.14)}.builder-pro-status[data-state="loading"],.builder-pro-status[data-state="saving"]{color:#d9d9ff;background:rgba(120,120,255,.12)}
.builder-pro-workspace{display:grid;grid-template-columns:390px minmax(0,1fr);min-height:calc(100vh - 198px)}
.builder-pro-sidebar{background:#101013;border-right:1px solid rgba(255,255,255,.1);display:flex;flex-direction:column;min-height:0}
.builder-pro-tabs{display:flex;border-bottom:1px solid rgba(255,255,255,.1);overflow:auto}.builder-pro-tab{flex:1;min-width:max-content;border:0;background:transparent;color:#aaa;padding:13px 10px;font-weight:800;cursor:pointer}.builder-pro-tab[aria-selected="true"]{color:#fff;background:#19191f;box-shadow:inset 0 -2px 0 #ff2525}
.builder-pro-panel{display:none;padding:16px;overflow:auto;min-height:0}.builder-pro-panel.is-active{display:block}
.builder-pro-tree{display:grid;gap:6px}.builder-pro-tree button{width:100%;text-align:left;border:1px solid rgba(255,255,255,.1);background:#17171c;color:#e9e9ec;border-radius:10px;padding:9px 10px;cursor:pointer}.builder-pro-tree button.is-selected{border-color:#ff2525;background:rgba(255,37,37,.13)}.builder-pro-tree small{color:#92929b}
.builder-pro-inspector{display:grid;gap:13px}.builder-pro-field{display:grid;gap:7px}.builder-pro-field label{font-size:12px;color:#b8b8c2;font-weight:800}.builder-pro-input{height:38px;padding:0 10px}.builder-pro-textarea{min-height:96px;padding:10px;resize:vertical}.builder-pro-textarea--json{min-height:420px;font-family:Consolas,monospace;font-size:12px;line-height:1.45}
.builder-pro-help{color:#9c9ca5;font-size:13px;line-height:1.5}.builder-pro-warning{margin:12px 16px 0;padding:10px 12px;border:1px solid rgba(255,210,122,.32);background:rgba(255,180,60,.1);color:#ffd99a;border-radius:12px}
.builder-pro-canvas{background:#1b1b1f;padding:18px;min-width:0;display:flex;flex-direction:column;gap:12px}.builder-pro-canvasbar{display:flex;align-items:center;justify-content:space-between;gap:10px;color:#aaa;font-size:13px}.builder-pro-frame-wrap{flex:1;min-height:620px;border-radius:16px;background:#050505;border:1px solid rgba(255,255,255,.12);box-shadow:0 26px 80px rgba(0,0,0,.35);overflow:hidden}.builder-pro-frame{width:100%;height:100%;min-height:620px;border:0;background:#050505}
@media (max-width: 980px){.builder-pro-workspace{grid-template-columns:1fr}.builder-pro-sidebar{border-right:0;border-bottom:1px solid rgba(255,255,255,.1)}.builder-pro-topbar{height:auto;min-height:58px;flex-wrap:wrap;padding:12px}.builder-pro-status{margin-left:0}.builder-pro-shell{margin:0}.builder-pro-frame-wrap,.builder-pro-frame{min-height:520px}}
</style>

<section class="builder-pro-shell" data-builder-pro-shell>
    <div class="builder-pro-topbar" data-bp-topbar>
        <div class="builder-pro-title">
            <strong>SentinelBuilder Pro</strong>
            <span>Admin builder shell</span>
        </div>
        <select class="builder-pro-select" data-bp-page-select aria-label="Select Builder Pro page">
            <?php foreach ($pageOptions as $optionSlug => $label): ?>
                <option value="<?= e($optionSlug) ?>" <?= $optionSlug === $slug ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="builder-pro-button builder-pro-button--ghost" type="button" data-bp-refresh>Refresh Preview</button>
        <button class="builder-pro-button builder-pro-button--primary" type="button" data-bp-save>Save JSON</button>
        <a class="builder-pro-button builder-pro-button--ghost" href="<?= e(site_url('/admin/builder-pro-preview.php?page=' . rawurlencode($slug))) ?>" target="_blank" rel="noopener" data-bp-open-preview>Open Preview</a>
        <a class="builder-pro-button builder-pro-button--ghost" href="<?= e(site_url('/admin/index.php')) ?>">Back to Admin</a>
        <span class="builder-pro-status" data-bp-status data-state="saved">Saved</span>
    </div>

    <?php if (($load['warning'] ?? '') !== ''): ?>
        <div class="builder-pro-warning" data-bp-warning><?= e((string)$load['warning']) ?></div>
    <?php endif; ?>

    <div class="builder-pro-workspace">
        <aside class="builder-pro-sidebar" data-bp-sidebar>
            <div class="builder-pro-tabs" role="tablist">
                <button class="builder-pro-tab" type="button" data-bp-tab-button="structure" aria-selected="true">Structure</button>
                <button class="builder-pro-tab" type="button" data-bp-tab-button="content" aria-selected="false">Content</button>
                <button class="builder-pro-tab" type="button" data-bp-tab-button="style" aria-selected="false">Style</button>
                <button class="builder-pro-tab" type="button" data-bp-tab-button="advanced" aria-selected="false">Advanced</button>
                <button class="builder-pro-tab" type="button" data-bp-tab-button="json" aria-selected="false">JSON</button>
            </div>

            <div class="builder-pro-panel is-active" data-bp-tab="structure">
                <p class="builder-pro-help">Select any page element to inspect its content, style, and advanced settings.</p>
                <div class="builder-pro-tree" data-bp-tree></div>
            </div>

            <div class="builder-pro-panel" data-bp-tab="content">
                <div class="builder-pro-inspector">
                    <p class="builder-pro-help" data-bp-selected-label>No element selected.</p>
                    <div class="builder-pro-field"><label>Name</label><input class="builder-pro-input" data-bp-field="name" type="text"></div>
                    <div class="builder-pro-field"><label>Text</label><textarea class="builder-pro-textarea" data-bp-field="settings.content.text"></textarea></div>
                    <div class="builder-pro-field"><label>Button Text</label><input class="builder-pro-input" data-bp-field="settings.content.button_text" type="text"></div>
                    <div class="builder-pro-field"><label>Button URL</label><input class="builder-pro-input" data-bp-field="settings.content.button_url" type="text"></div>
                    <div class="builder-pro-field"><label>Image Path</label><input class="builder-pro-input" data-bp-field="settings.content.image_path" type="text"></div>
                    <div class="builder-pro-field"><label>Alt Text</label><input class="builder-pro-input" data-bp-field="settings.content.alt_text" type="text"></div>
                    <div class="builder-pro-field"><label>Dynamic Tag</label><input class="builder-pro-input" data-bp-field="settings.content.dynamic_tag" type="text" placeholder="site.name"></div>
                </div>
            </div>

            <div class="builder-pro-panel" data-bp-tab="style">
                <div class="builder-pro-inspector">
                    <div class="builder-pro-field"><label>Display</label><select class="builder-pro-input" data-bp-field="settings.style.display"><option value=""></option><option>block</option><option>flex</option><option>grid</option><option>none</option></select></div>
                    <div class="builder-pro-field"><label>Flex Direction</label><select class="builder-pro-input" data-bp-field="settings.style.flex_direction"><option value=""></option><option>row</option><option>column</option><option>row-reverse</option><option>column-reverse</option></select></div>
                    <div class="builder-pro-field"><label>Justify Content</label><select class="builder-pro-input" data-bp-field="settings.style.justify_content"><option value=""></option><option>flex-start</option><option>center</option><option>flex-end</option><option>space-between</option><option>space-around</option><option>space-evenly</option></select></div>
                    <div class="builder-pro-field"><label>Align Items</label><select class="builder-pro-input" data-bp-field="settings.style.align_items"><option value=""></option><option>stretch</option><option>flex-start</option><option>center</option><option>flex-end</option><option>baseline</option></select></div>
                    <div class="builder-pro-field"><label>Gap</label><input class="builder-pro-input" data-bp-field="settings.style.gap" type="text" placeholder="24px"></div>
                    <div class="builder-pro-field"><label>Text Color</label><input class="builder-pro-input" data-bp-field="settings.style.color" type="text" placeholder="#ffffff"></div>
                    <div class="builder-pro-field"><label>Background Color</label><input class="builder-pro-input" data-bp-field="settings.style.background_color" type="text" placeholder="#050505"></div>
                    <div class="builder-pro-field"><label>Radius</label><input class="builder-pro-input" data-bp-field="settings.style.radius" type="text" placeholder="14px"></div>
                </div>
            </div>

            <div class="builder-pro-panel" data-bp-tab="advanced">
                <div class="builder-pro-inspector">
                    <div class="builder-pro-field"><label>Anchor ID</label><input class="builder-pro-input" data-bp-field="settings.advanced.anchor_id" type="text"></div>
                    <div class="builder-pro-field"><label>Custom Classes</label><input class="builder-pro-input" data-bp-field="settings.advanced.custom_classes" type="text" placeholder="container hero"></div>
                    <div class="builder-pro-field"><label>Z Index</label><input class="builder-pro-input" data-bp-field="settings.advanced.z_index" type="text"></div>
                    <div class="builder-pro-field"><label>Margin</label><input class="builder-pro-input" data-bp-field="settings.advanced.margin" type="text" placeholder="0px"></div>
                    <div class="builder-pro-field"><label>Padding</label><input class="builder-pro-input" data-bp-field="settings.advanced.padding" type="text" placeholder="24px"></div>
                    <div class="builder-pro-field"><label>Responsive Summary</label><textarea class="builder-pro-textarea" data-bp-responsive readonly></textarea></div>
                </div>
            </div>

            <div class="builder-pro-panel" data-bp-tab="json">
                <div class="builder-pro-inspector">
                    <p class="builder-pro-help">Advanced editor. Validate before saving if you edit raw JSON directly.</p>
                    <textarea class="builder-pro-textarea builder-pro-textarea--json" data-bp-json spellcheck="false"><?= e($jsonText) ?></textarea>
                    <button class="builder-pro-button" type="button" data-bp-validate>Validate JSON</button>
                    <button class="builder-pro-button builder-pro-button--ghost" type="button" data-bp-reset-sample>Reset to Sample</button>
                </div>
            </div>
        </aside>

        <section class="builder-pro-canvas" data-bp-preview-pane>
            <div class="builder-pro-canvasbar">
                <span><?= e((string)($pageData['page']['title'] ?? 'Builder page')) ?> / <?= e($slug) ?></span>
                <span data-bp-preview-note>Renderer preview</span>
            </div>
            <div class="builder-pro-frame-wrap">
                <iframe class="builder-pro-frame" title="SentinelBuilder Pro preview" data-bp-preview-frame sandbox="allow-same-origin" srcdoc="<?= $previewSrcdoc ?>"></iframe>
            </div>
        </section>
    </div>
</section>

<script type="application/json" id="builder-pro-config"><?= e(json_encode([
    'page' => $slug,
    'csrf' => $csrfToken,
    'apiUrl' => site_url('/admin/builder-pro-api.php'),
    'previewUrl' => site_url('/admin/builder-pro-preview.php?page=' . rawurlencode($slug)),
    'initialJson' => $pageData,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></script>
<script>
(function(){
    const config = JSON.parse(document.getElementById('builder-pro-config').textContent);
    const state = { page: config.page, data: config.initialJson, selectedId: (config.initialJson.tree && config.initialJson.tree.id) || null, dirty: false };
    const shell = document.querySelector('[data-builder-pro-shell]');
    const treeEl = shell.querySelector('[data-bp-tree]');
    const jsonEl = shell.querySelector('[data-bp-json]');
    const statusEl = shell.querySelector('[data-bp-status]');
    const frame = shell.querySelector('[data-bp-preview-frame]');
    const selectedLabel = shell.querySelector('[data-bp-selected-label]');
    const responsiveEl = shell.querySelector('[data-bp-responsive]');

    function setStatus(label, type){ statusEl.textContent = label; statusEl.dataset.state = type; }
    function markDirty(){ state.dirty = true; setStatus('Unsaved', 'unsaved'); syncJson(); }
    function syncJson(){ jsonEl.value = JSON.stringify(state.data, null, 2); }
    function parseJson(){ try { state.data = JSON.parse(jsonEl.value); return true; } catch (error) { setStatus('Error: invalid JSON', 'error'); return false; } }
    function getPath(obj, path){ return path.split('.').reduce((carry, part) => carry && Object.prototype.hasOwnProperty.call(carry, part) ? carry[part] : '', obj); }
    function setPath(obj, path, value){
        const parts = path.split('.');
        let cursor = obj;
        for (let i = 0; i < parts.length - 1; i += 1) {
            const part = parts[i];
            if (!cursor[part] || typeof cursor[part] !== 'object' || Array.isArray(cursor[part])) cursor[part] = {};
            cursor = cursor[part];
        }
        const finalKey = parts[parts.length - 1];
        if (value === '') delete cursor[finalKey]; else cursor[finalKey] = value;
    }
    function walk(element, callback, depth){
        if (!element || typeof element !== 'object') return null;
        if (callback(element, depth || 0) === false) return element;
        (element.children || []).forEach(child => walk(child, callback, (depth || 0) + 1));
        return null;
    }
    function findElement(id){ let found = null; walk(state.data.tree, el => { if (el.id === id) { found = el; return false; } return true; }); return found; }
    function renderTree(){
        treeEl.innerHTML = '';
        walk(state.data.tree, (element, depth) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = element.id === state.selectedId ? 'is-selected' : '';
            button.style.marginLeft = Math.min(depth * 13, 52) + 'px';
            button.dataset.elementId = element.id;
            button.innerHTML = '<strong>' + escapeHtml(element.name || element.type || 'Element') + '</strong><br><small>' + escapeHtml(element.type || '') + ' / ' + escapeHtml(element.id || '') + '</small>';
            button.addEventListener('click', () => selectElement(element.id));
            treeEl.appendChild(button);
        });
    }
    function selectElement(id){
        state.selectedId = id;
        const element = findElement(id);
        renderTree();
        fillFields(element);
        showTab('content');
    }
    function fillFields(element){
        selectedLabel.textContent = element ? (element.name || element.type || 'Selected element') : 'No element selected.';
        shell.querySelectorAll('[data-bp-field]').forEach(input => {
            input.value = element ? normalizeFieldValue(getPath(element, input.dataset.bpField)) : '';
        });
        responsiveEl.value = element && element.settings ? JSON.stringify(element.settings.responsive || {}, null, 2) : '';
    }
    function normalizeFieldValue(value){
        if (Array.isArray(value)) return value.join(' ');
        if (value && typeof value === 'object') return JSON.stringify(value);
        return value == null ? '' : String(value);
    }
    function escapeHtml(value){
        return String(value).replace(/[&<>"']/g, character => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[character]));
    }
    function showTab(tab){
        shell.querySelectorAll('[data-bp-tab-button]').forEach(button => button.setAttribute('aria-selected', button.dataset.bpTabButton === tab ? 'true' : 'false'));
        shell.querySelectorAll('[data-bp-tab]').forEach(panel => panel.classList.toggle('is-active', panel.dataset.bpTab === tab));
    }
    async function api(action, payload){
        const body = new URLSearchParams();
        body.set('action', action);
        body.set('csrf_token', config.csrf);
        Object.keys(payload || {}).forEach(key => body.set(key, payload[key]));
        const response = await fetch(config.apiUrl, {method:'POST', headers:{'Accept':'application/json'}, body});
        return response.json();
    }
    async function renderPreview(){
        if (!parseJson()) return;
        setStatus('Loading', 'loading');
        const result = await api('render_preview', {page: state.page, builder_json: JSON.stringify(state.data)});
        if (!result.ok) { setStatus(result.message || 'Preview error', 'error'); return; }
        frame.srcdoc = result.document;
        setStatus(state.dirty ? 'Unsaved' : 'Saved', state.dirty ? 'unsaved' : 'saved');
    }
    async function save(){
        if (!parseJson()) return;
        setStatus('Saving', 'saving');
        const result = await api('save_page', {page: state.page, status: (state.data.page && state.data.page.status) || 'draft', builder_json: JSON.stringify(state.data)});
        if (!result.ok) { setStatus(result.message || 'Save failed', 'error'); return; }
        if (result.page) state.data = result.page;
        state.dirty = false;
        syncJson();
        renderTree();
        fillFields(findElement(state.selectedId));
        await renderPreview();
        setStatus(result.saved ? 'Saved' : 'Sample Mode', result.saved ? 'saved' : 'unsaved');
    }
    shell.querySelectorAll('[data-bp-tab-button]').forEach(button => button.addEventListener('click', () => showTab(button.dataset.bpTabButton)));
    shell.querySelectorAll('[data-bp-field]').forEach(input => input.addEventListener('input', () => {
        const element = findElement(state.selectedId);
        if (!element) return;
        let value = input.value;
        if (input.dataset.bpField === 'settings.advanced.custom_classes') value = value.trim() === '' ? '' : value.trim().split(/\s+/);
        setPath(element, input.dataset.bpField, value);
        markDirty();
    }));
    jsonEl.addEventListener('input', () => { state.dirty = true; setStatus('Unsaved', 'unsaved'); });
    shell.querySelector('[data-bp-validate]').addEventListener('click', async () => {
        if (!parseJson()) return;
        const result = await api('validate_json', {builder_json: JSON.stringify(state.data)});
        setStatus(result.ok ? 'Valid JSON' : 'Error: invalid schema', result.ok ? 'saved' : 'error');
        if (result.ok) { renderTree(); fillFields(findElement(state.selectedId)); }
    });
    shell.querySelector('[data-bp-refresh]').addEventListener('click', renderPreview);
    shell.querySelector('[data-bp-save]').addEventListener('click', save);
    shell.querySelector('[data-bp-reset-sample]').addEventListener('click', async () => {
        const result = await api('reset_sample', {page: state.page});
        if (!result.ok) { setStatus(result.message || 'Reset failed', 'error'); return; }
        state.data = result.page;
        state.selectedId = state.data.tree.id;
        state.dirty = true;
        syncJson();
        renderTree();
        fillFields(findElement(state.selectedId));
        await renderPreview();
        setStatus('Unsaved', 'unsaved');
    });
    shell.querySelector('[data-bp-page-select]').addEventListener('change', event => {
        window.location.href = '?page=' + encodeURIComponent(event.target.value);
    });
    renderTree();
    fillFields(findElement(state.selectedId));
})();
</script>
<?php render_admin_footer(); ?>
