(function () {
    const previewDocument = document.querySelector('[data-bp-preview-document]');
    if (previewDocument) {
        initBuilderProPreviewDocument();
        return;
    }

    const shell = document.querySelector('[data-builder-pro-shell]');
    if (!shell) {
        return;
    }

    const state = {
        page: shell.dataset.bpPage || 'home',
        apiUrl: shell.dataset.bpApiUrl || '/admin/builder-pro-api.php',
        previewUrl: shell.dataset.bpPreviewUrl || '/admin/builder-pro-preview.php?page=home',
        csrf: shell.dataset.bpCsrf || '',
        storageState: shell.dataset.bpStorageState || 'sample_mode',
        sourceLabel: shell.dataset.bpSourceLabel || '',
        data: {},
        selectedId: null,
        activeTab: 'elements',
        dirty: false
    };

    const treeEl = shell.querySelector('[data-bp-tree]');
    const jsonEl = shell.querySelector('[data-bp-json]');
    const statusEl = shell.querySelector('[data-bp-status]');
    const frame = shell.querySelector('[data-bp-preview-frame]');
    const selectedLabel = shell.querySelector('[data-bp-selected-label]');
    const selectedMeta = shell.querySelector('[data-bp-selected-meta]');
    const responsiveEl = shell.querySelector('[data-bp-responsive]');
    const previewNote = shell.querySelector('[data-bp-preview-note]');
    const storageStateLabel = shell.querySelector('[data-bp-storage-state-label]');
    const inspectorEmpty = shell.querySelector('[data-bp-inspector-empty]');
    const contentPanel = shell.querySelector('[data-bp-tab="content"]');
    const selectedDropZone = shell.querySelector('[data-bp-selected-drop-zone]');
    const mediaListEl = shell.querySelector('[data-bp-media-list]');
    const mediaMessageEl = shell.querySelector('[data-bp-media-message]');
    let mediaLoaded = false;

    const contentFieldsByType = {
        logo: ['name', 'settings.content.text', 'settings.content.url', 'settings.content.image_path', 'settings.content.alt_text', 'settings.content.tagline'],
        nav_item: ['name', 'settings.content.text', 'settings.content.url'],
        social_link: ['name', 'settings.content.text', 'settings.content.url'],
        button: ['name', 'settings.content.button_text', 'settings.content.button_url', 'settings.content.text', 'settings.content.url'],
        heading: ['name', 'settings.content.text', 'settings.content.dynamic_tag'],
        text: ['name', 'settings.content.text', 'settings.content.dynamic_tag'],
        dynamic_text: ['name', 'settings.content.text', 'settings.content.dynamic_tag'],
        image: ['name', 'settings.content.image_path', 'settings.content.alt_text', 'settings.content.link_url'],
        page_content: ['name'],
        section: ['name'],
        container: ['name'],
        column: ['name'],
        grid: ['name'],
        footer: ['name'],
        footer_column: ['name'],
        footer_nav: ['name'],
        pricing_card: ['name', 'settings.content.name', 'settings.content.price', 'settings.content.button_text', 'settings.content.button_url'],
        faq: ['name', 'settings.content.text'],
        code_snippet: ['name', 'settings.content.label', 'settings.content.code'],
        repeater: ['name']
    };

    function setStatus(label, type) {
        if (!statusEl) {
            return;
        }
        statusEl.textContent = label;
        statusEl.dataset.state = type;
    }

    function storageStatusLabel() {
        if (state.storageState === 'storage_ready' && state.sourceLabel) {
            return state.sourceLabel;
        }
        if (state.storageState === 'storage_ready') {
            return 'Storage Ready';
        }
        if (state.storageState === 'missing_record') {
            return 'Missing Builder Page (Missing Page Record)';
        }
        if (state.storageState === 'storage_error') {
            return 'Storage Error';
        }
        return 'Sample Mode - builder_pages table is not installed';
    }

    function storageStatusState() {
        if (state.storageState === 'storage_ready') {
            return 'saved';
        }
        if (state.storageState === 'missing_record') {
            return 'missing';
        }
        if (state.storageState === 'storage_error') {
            return 'error';
        }
        return 'sample';
    }

    function updateStorageLabel() {
        if (storageStateLabel) {
            storageStateLabel.textContent = storageStatusLabel();
        }
    }

    function markDirty() {
        state.dirty = true;
        setStatus('Unsaved', 'unsaved');
        syncJson();
    }

    function syncJson() {
        if (jsonEl) {
            jsonEl.value = JSON.stringify(state.data, null, 2);
        }
    }

    function parseJson() {
        try {
            state.data = JSON.parse(jsonEl ? jsonEl.value : '{}');
            if (!state.selectedId && state.data.tree) {
                state.selectedId = state.data.tree.id || null;
            }
            return true;
        } catch (error) {
            setStatus('Error', 'error');
            return false;
        }
    }

    function getPath(obj, path) {
        return path.split('.').reduce((carry, part) => (
            carry && Object.prototype.hasOwnProperty.call(carry, part) ? carry[part] : ''
        ), obj);
    }

    function coerceFieldValue(path, value) {
        const trimmed = value.trim();
        if (trimmed === '') {
            return '';
        }
        if (path === 'settings.advanced.custom_classes') {
            return trimmed.split(/\s+/);
        }
        if (['settings.advanced.visibility', 'settings.advanced.margin', 'settings.advanced.padding'].includes(path) && /^[\[{]/.test(trimmed)) {
            try {
                return JSON.parse(trimmed);
            } catch (error) {
                return trimmed;
            }
        }
        return value;
    }

    function setPath(obj, path, value) {
        const parts = path.split('.');
        let cursor = obj;
        for (let index = 0; index < parts.length - 1; index += 1) {
            const part = parts[index];
            if (!cursor[part] || typeof cursor[part] !== 'object' || Array.isArray(cursor[part])) {
                cursor[part] = {};
            }
            cursor = cursor[part];
        }
        const finalKey = parts[parts.length - 1];
        if (value === '') {
            delete cursor[finalKey];
        } else {
            cursor[finalKey] = value;
        }
    }

    function contentFieldFromPath(path) {
        const prefix = 'settings.content.';
        return path && path.startsWith(prefix) ? path.slice(prefix.length) : '';
    }

    function styleFieldFromPath(path) {
        const prefix = 'settings.style.';
        return path && path.startsWith(prefix) ? path.slice(prefix.length) : '';
    }

    function ensureContent(element) {
        element.settings = element.settings && typeof element.settings === 'object' && !Array.isArray(element.settings) ? element.settings : {};
        element.settings.content = element.settings.content && typeof element.settings.content === 'object' && !Array.isArray(element.settings.content) ? element.settings.content : {};
        return element.settings.content;
    }

    function ensureStyle(element) {
        element.settings = element.settings && typeof element.settings === 'object' && !Array.isArray(element.settings) ? element.settings : {};
        element.settings.style = element.settings.style && typeof element.settings.style === 'object' && !Array.isArray(element.settings.style) ? element.settings.style : {};
        return element.settings.style;
    }

    function updateElementContentField(element, field, value) {
        if (!element || !field || !/^[a-zA-Z0-9_-]{1,80}$/.test(field)) {
            return false;
        }
        const content = ensureContent(element);
        content[field] = value;
        return true;
    }

    function updateElementStyleField(element, field, value) {
        if (!element || !field || !/^[a-zA-Z0-9_-]{1,80}$/.test(field)) {
            return false;
        }
        const style = ensureStyle(element);
        style[field] = value;
        return true;
    }

    function buildPatch(element) {
        const settings = element.settings || {};
        return {
            name: element.name || '',
            settings: {
                content: settings.content || {},
                style: settings.style || {},
                advanced: settings.advanced || {}
            }
        };
    }

    function walk(element, callback, depth) {
        if (!element || typeof element !== 'object') {
            return null;
        }
        if (callback(element, depth || 0) === false) {
            return element;
        }
        (element.children || []).forEach((child) => walk(child, callback, (depth || 0) + 1));
        return null;
    }

    function findElement(id) {
        let found = null;
        walk(state.data.tree, (element) => {
            if (element.id === id) {
                found = element;
                return false;
            }
            return true;
        });
        return found;
    }

    function findParentInfo(id) {
        let found = null;
        function visit(parent) {
            if (!parent || !Array.isArray(parent.children) || found) {
                return;
            }
            parent.children.forEach((child, index) => {
                if (found || !child || typeof child !== 'object') {
                    return;
                }
                if (child.id === id) {
                    found = { parent, index, siblings: parent.children };
                    return;
                }
                visit(child);
            });
        }
        visit(state.data.tree);
        return found;
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, (character) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[character]));
    }

    function escapeCssIdentifier(value) {
        if (window.CSS && typeof window.CSS.escape === 'function') {
            return window.CSS.escape(String(value));
        }
        return String(value).replace(/[^a-zA-Z0-9_-]/g, '\\$&');
    }

    function renderTree() {
        if (!treeEl || !state.data.tree) {
            return;
        }
        treeEl.innerHTML = '';
        walk(state.data.tree, (element, depth) => {
            const row = document.createElement('div');
            const normalizedDepth = Math.min(depth, 6);
            row.className = 'sbp-tree-node sbp-depth-' + normalizedDepth + (element.id === state.selectedId ? ' is-selected' : '');
            row.dataset.elementId = element.id || '';
            row.dataset.sbpTreeNode = element.id || '';
            row.dataset.sbpTreeNodeType = element.type || '';
            row.draggable = depth > 0;
            row.innerHTML = '<button class="sbp-tree-select" type="button"><span class="sbp-drag-handle" data-bp-drag-handle aria-hidden="true">::</span><span><span class="sbp-node-name">' + escapeHtml(element.name || element.type || 'Element') + '</span><span class="sbp-node-id">' + escapeHtml(element.id || '') + '</span></span><span class="sbp-type-badge">' + escapeHtml(element.type || '') + '</span></button><span class="sbp-tree-actions"><button type="button" data-bp-move-up="' + escapeHtml(element.id || '') + '" aria-label="Move up">Up</button><button type="button" data-bp-move-down="' + escapeHtml(element.id || '') + '" aria-label="Move down">Down</button></span>';
            row.querySelector('.sbp-tree-select').addEventListener('click', () => selectElement(element.id));
            row.addEventListener('dragstart', onTreeDragStart);
            row.addEventListener('dragover', onTreeDragOver);
            row.addEventListener('dragleave', onTreeDragLeave);
            row.addEventListener('drop', onTreeDrop);
            row.querySelector('[data-bp-move-up]').addEventListener('click', (event) => {
                event.stopPropagation();
                moveNodeSibling(element.id, 'up');
            });
            row.querySelector('[data-bp-move-down]').addEventListener('click', (event) => {
                event.stopPropagation();
                moveNodeSibling(element.id, 'down');
            });
            treeEl.appendChild(row);
        });
    }

    function selectElement(id, options) {
        const nodeId = String(id || '').trim();
        if (!/^[a-zA-Z0-9_-]{1,140}$/.test(nodeId)) {
            setStatus('Element not found', 'error');
            return false;
        }
        const element = findElement(nodeId);
        if (!element) {
            setStatus('Element not found', 'error');
            return false;
        }
        state.selectedId = nodeId;
        renderTree();
        fillFields(element);
        showTab('content');
        if (!options || options.highlight !== false) {
            highlightPreviewNode(nodeId);
        }
        return true;
    }

    function normalizeFieldValue(value) {
        if (Array.isArray(value)) {
            return value.join(' ');
        }
        if (value && typeof value === 'object') {
            return JSON.stringify(value, null, 2);
        }
        return value == null ? '' : String(value);
    }

    function fillFields(element) {
        if (selectedLabel) {
            selectedLabel.textContent = element ? (element.name || element.type || 'Selected element') : 'No element selected.';
        }
        if (selectedMeta) {
            selectedMeta.textContent = element ? ((element.type || '') + ' / ' + (element.id || '')) : 'Select from Navigator or click the canvas to edit content.';
        }
        shell.querySelectorAll('[data-bp-field]').forEach((input) => {
            input.value = element ? normalizeFieldValue(getPath(element, input.dataset.bpField)) : '';
        });
        updateContentFieldVisibility(element);
        if (responsiveEl) {
            responsiveEl.value = element && element.settings ? JSON.stringify(element.settings.responsive || {}, null, 2) : '';
        }
        updateSelectedDropZone(element);
    }

    function syncSidebarContentField(field, value) {
        shell.querySelectorAll('[data-bp-field]').forEach((input) => {
            if (contentFieldFromPath(input.dataset.bpField) === field) {
                input.value = value;
            }
        });
    }

    function updateContentFieldVisibility(element) {
        if (!contentPanel) {
            return;
        }
        const type = element && element.type ? element.type : '';
        const allowed = contentFieldsByType[type] || ['name'];
        let visibleFields = 0;
        contentPanel.querySelectorAll('[data-bp-field]').forEach((input) => {
            const row = input.closest('.sbp-field');
            if (!row) {
                return;
            }
            const visible = allowed.includes(input.dataset.bpField);
            row.hidden = !visible;
            if (visible) {
                visibleFields += 1;
            }
        });
        if (inspectorEmpty) {
            inspectorEmpty.hidden = Boolean(element && visibleFields > 1);
        }
    }

    function updateSelectedDropZone(element) {
        if (!selectedDropZone) {
            return;
        }
        const title = selectedDropZone.querySelector('strong');
        const copy = selectedDropZone.querySelector('span');
        if (!element) {
            if (title) {
                title.textContent = 'Add to selected';
            }
            if (copy) {
                copy.textContent = 'Select a section, container, column, or page content node first.';
            }
            return;
        }
        if (title) {
            title.textContent = 'Add to selected: ' + (element.name || element.type || element.id || 'Element');
        }
        if (copy) {
            copy.textContent = 'Drop here or click a widget card. Invalid child placements are rejected.';
        }
    }

    // Tab switching logic for the Builder Pro sidebar.
    function showTab(tab) {
        state.activeTab = tab;
        shell.querySelectorAll('[data-bp-tab-button]').forEach((button) => {
            button.setAttribute('aria-selected', button.dataset.bpTabButton === tab ? 'true' : 'false');
        });
        shell.querySelectorAll('[data-bp-tab]').forEach((panel) => {
            panel.classList.toggle('is-active', panel.dataset.bpTab === tab);
        });
        if (tab === 'media') {
            loadMedia();
        }
    }

    async function api(action, payload) {
        const body = new URLSearchParams();
        body.set('action', action);
        body.set('csrf_token', state.csrf);
        Object.keys(payload || {}).forEach((key) => body.set(key, payload[key]));
        const response = await fetch(state.apiUrl, {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body
        });
        return response.json();
    }

    async function loadMedia() {
        if (!mediaListEl || mediaLoaded) {
            return;
        }
        if (mediaMessageEl) {
            mediaMessageEl.textContent = 'Loading media library...';
        }
        const result = await api('list_media', { page: state.page });
        mediaLoaded = true;
        if (!result.ok) {
            if (mediaMessageEl) {
                mediaMessageEl.textContent = result.message || 'Media library is unavailable.';
            }
            return;
        }
        renderMedia(result.media || []);
    }

    function renderMedia(media) {
        if (!mediaListEl) {
            return;
        }
        mediaListEl.innerHTML = '';
        if (mediaMessageEl) {
            mediaMessageEl.textContent = media.length ? 'Select an upload for the current element.' : 'No active uploaded media found.';
        }
        media.forEach((asset) => {
            const card = document.createElement('article');
            card.className = 'sbp-media-card';
            const title = asset.title || asset.original_name || asset.file_path || 'Media asset';
            const alt = asset.alt_text || title;
            card.innerHTML = '<img src="' + escapeHtml(asset.file_path || '') + '" alt="' + escapeHtml(alt) + '" loading="lazy">'
                + '<strong>' + escapeHtml(title) + '</strong>'
                + '<small>' + escapeHtml(asset.category || 'misc') + '</small>'
                + '<code>' + escapeHtml(asset.file_path || '') + '</code>'
                + '<div class="sbp-media-actions"><button type="button" data-bp-set-media-image>Set as image</button><button type="button" data-bp-set-media-background>Set as background</button></div>';
            card.querySelector('[data-bp-set-media-image]').addEventListener('click', () => applyMediaToSelected(asset, 'image'));
            card.querySelector('[data-bp-set-media-background]').addEventListener('click', () => applyMediaToSelected(asset, 'background'));
            mediaListEl.appendChild(card);
        });
    }

    function applyMediaToSelected(asset, mode) {
        const element = findElement(state.selectedId);
        if (!element || !asset || !asset.file_path) {
            setStatus('Select an element first', 'error');
            return;
        }
        if (mode === 'background') {
            updateElementStyleField(element, 'background_image', asset.file_path);
            const style = ensureStyle(element);
            if (!style.background_size) {
                style.background_size = 'cover';
            }
            if (!style.background_position) {
                style.background_position = 'center center';
            }
            if (!style.background_repeat) {
                style.background_repeat = 'no-repeat';
            }
            markDirty();
            fillFields(element);
            sendLivePreviewPatch(element, '', 'background_image');
            showTab('style');
            return;
        }

        updateElementContentField(element, 'image_path', asset.file_path);
        if (asset.alt_text && !getPath(element, 'settings.content.alt_text')) {
            updateElementContentField(element, 'alt_text', asset.alt_text);
        }
        markDirty();
        fillFields(element);
        sendLivePreviewPatch(element, 'image_path', '');
        showTab('content');
    }

    // Refresh preview logic renders current JSON through the API and loads a CSP-safe preview route.
    async function refreshPreview() {
        if (!parseJson()) {
            return;
        }
        setStatus('Loading', 'loading');
        const result = await api('render_preview', {
            page: state.page,
            builder_json: JSON.stringify(state.data)
        });
        if (!result.ok) {
            setStatus('Error', 'error');
            return;
        }
        if (frame && result.preview_url) {
            frame.src = result.preview_url;
        } else if (frame) {
            frame.src = state.previewUrl + (state.previewUrl.includes('?') ? '&' : '?') + '_=' + Date.now();
        }
        setStatus(state.dirty ? 'Unsaved' : storageStatusLabel(), state.dirty ? 'unsaved' : storageStatusState());
    }

    // Save JSON logic preserves Builder-Pro-3 storage behavior and sample-mode warning.
    async function saveJson() {
        if (!parseJson()) {
            return;
        }
        setStatus('Saving', 'saving');
        const result = await api('save_page', {
            page: state.page,
            status: (state.data.page && state.data.page.status) || 'draft',
            builder_json: JSON.stringify(state.data)
        });
        if (!result.ok) {
            setStatus('Error', 'error');
            return;
        }
        if (result.page) {
            state.data = result.page;
        }
        state.dirty = false;
        state.storageState = result.storage_state || (result.saved ? 'storage_ready' : 'sample_mode');
        state.sourceLabel = result.source_label || state.sourceLabel;
        updateStorageLabel();
        syncJson();
        renderTree();
        fillFields(findElement(state.selectedId));
        await refreshPreview();
        setStatus(result.saved ? 'Storage Ready' : storageStatusLabel(), result.saved ? 'saved' : storageStatusState());
    }

    async function saveSelectedNode() {
        if (!parseJson()) {
            return;
        }
        const element = findElement(state.selectedId);
        if (!element) {
            setStatus('Error', 'error');
            return;
        }
        setStatus('Saving', 'saving');
        const result = await api('save_node', {
            page: state.page,
            node_id: state.selectedId,
            patch: JSON.stringify(buildPatch(element))
        });
        if (!result.ok) {
            setStatus('Error', 'error');
            return;
        }
        if (result.page) {
            state.data = result.page;
        }
        state.dirty = false;
        state.storageState = result.storage_state || 'storage_ready';
        state.sourceLabel = result.source_label || state.sourceLabel;
        syncJson();
        renderTree();
        fillFields(findElement(state.selectedId));
        updateStorageLabel();
        await refreshPreview();
        highlightPreviewNode(state.selectedId);
        setStatus('Saved', 'saved');
    }

    async function savePrimaryAction() {
        if (state.activeTab === 'json' || !state.selectedId || !findElement(state.selectedId)) {
            await saveJson();
            return;
        }
        await saveSelectedNode();
    }

    async function validateJson() {
        if (!parseJson()) {
            return;
        }
        const result = await api('validate_json', {
            builder_json: JSON.stringify(state.data)
        });
        setStatus(result.ok ? 'Valid JSON' : 'Error', result.ok ? (state.dirty ? 'unsaved' : 'saved') : 'error');
        if (result.ok) {
            renderTree();
            fillFields(findElement(state.selectedId));
        }
    }

    async function resetSample() {
        const result = await api('reset_sample', { page: state.page });
        if (!result.ok) {
            setStatus('Error', 'error');
            return;
        }
        state.data = result.page;
        state.selectedId = state.data.tree.id;
        state.dirty = true;
        state.storageState = result.storage_state || state.storageState;
        state.sourceLabel = result.source_label || state.sourceLabel;
        updateStorageLabel();
        syncJson();
        renderTree();
        fillFields(findElement(state.selectedId));
        if (frame && result.preview_url) {
            frame.src = result.preview_url;
        } else {
            await refreshPreview();
        }
        setStatus('Unsaved', 'unsaved');
    }

    async function addWidgetToParent(widgetType, parentId, position) {
        if (!parseJson()) {
            return;
        }
        const targetParentId = parentId || state.selectedId || (state.data.tree && state.data.tree.id) || '';
        if (!targetParentId) {
            setStatus('Select a parent first', 'error');
            return;
        }
        setStatus('Saving', 'saving');
        const result = await api('add_node', {
            page: state.page,
            parent_node_id: targetParentId,
            widget_type: widgetType,
            position: position || 'end'
        });
        if (!result.ok) {
            setStatus(result.message || 'Invalid drop', 'error');
            return;
        }
        if (result.page) {
            state.data = result.page;
        }
        state.dirty = false;
        state.selectedId = result.node && result.node.id ? result.node.id : state.selectedId;
        state.storageState = result.storage_state || 'storage_ready';
        state.sourceLabel = result.source_label || state.sourceLabel;
        updateStorageLabel();
        syncJson();
        renderTree();
        fillFields(findElement(state.selectedId));
        await refreshPreview();
        highlightPreviewNode(state.selectedId);
        setStatus('Saved', 'saved');
    }

    async function moveNode(nodeId, targetParentId, position, beforeNodeId, afterNodeId) {
        if (!parseJson()) {
            return;
        }
        setStatus('Saving', 'saving');
        const result = await api('move_node', {
            page: state.page,
            node_id: nodeId,
            target_parent_id: targetParentId,
            position: position || 'end',
            before_node_id: beforeNodeId || '',
            after_node_id: afterNodeId || ''
        });
        if (!result.ok) {
            setStatus(result.message || 'Invalid move', 'error');
            return;
        }
        if (result.page) {
            state.data = result.page;
        }
        state.dirty = false;
        state.selectedId = result.node && result.node.id ? result.node.id : nodeId;
        state.storageState = result.storage_state || 'storage_ready';
        state.sourceLabel = result.source_label || state.sourceLabel;
        updateStorageLabel();
        syncJson();
        renderTree();
        fillFields(findElement(state.selectedId));
        await refreshPreview();
        highlightPreviewNode(state.selectedId);
        setStatus('Saved', 'saved');
    }

    function moveNodeSibling(nodeId, direction) {
        const info = findParentInfo(nodeId);
        if (!info) {
            setStatus('Element cannot be moved', 'error');
            return;
        }
        if (direction === 'up') {
            if (info.index <= 0) {
                setStatus('Already first', 'error');
                return;
            }
            moveNode(nodeId, info.parent.id || '', 'before', info.siblings[info.index - 1].id || '', '');
            return;
        }
        if (info.index >= info.siblings.length - 1) {
            setStatus('Already last', 'error');
            return;
        }
        moveNode(nodeId, info.parent.id || '', 'after', '', info.siblings[info.index + 1].id || '');
    }

    function onTreeDragStart(event) {
        const row = event.currentTarget;
        if (!row || !row.dataset.elementId) {
            return;
        }
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('application/x-sbp-node-id', row.dataset.elementId);
        row.classList.add('is-dragging');
    }

    function onTreeDragOver(event) {
        event.preventDefault();
        event.dataTransfer.dropEffect = Array.from(event.dataTransfer.types || []).includes('application/x-sbp-widget-type') ? 'copy' : 'move';
        event.currentTarget.classList.add('is-drop-target');
    }

    function onTreeDragLeave(event) {
        event.currentTarget.classList.remove('is-drop-target');
    }

    function onTreeDrop(event) {
        event.preventDefault();
        const row = event.currentTarget;
        row.classList.remove('is-drop-target');
        shell.querySelectorAll('.is-dragging').forEach((item) => item.classList.remove('is-dragging'));
        const targetParentId = row.dataset.elementId || '';
        const widgetType = event.dataTransfer.getData('application/x-sbp-widget-type');
        if (widgetType) {
            addWidgetToParent(widgetType, targetParentId, 'end');
            return;
        }
        const nodeId = event.dataTransfer.getData('application/x-sbp-node-id');
        if (nodeId && nodeId !== targetParentId) {
            moveNode(nodeId, targetParentId, 'end', '', '');
        }
    }

    shell.querySelectorAll('[data-bp-tab-button]').forEach((button) => {
        button.addEventListener('click', () => showTab(button.dataset.bpTabButton));
    });

    shell.querySelectorAll('[data-sbp-widget-type]').forEach((card) => {
        card.addEventListener('dragstart', (event) => {
            event.dataTransfer.effectAllowed = 'copy';
            event.dataTransfer.setData('application/x-sbp-widget-type', card.dataset.sbpWidgetType || '');
            card.classList.add('is-dragging');
        });
        card.addEventListener('dragend', () => card.classList.remove('is-dragging'));
        card.addEventListener('click', () => addWidgetToParent(card.dataset.sbpWidgetType || '', state.selectedId || '', 'end'));
    });

    shell.querySelectorAll('[data-bp-selected-drop-zone]').forEach((zone) => {
        zone.addEventListener('dragover', (event) => {
            if (!Array.from(event.dataTransfer.types || []).includes('application/x-sbp-widget-type')) {
                return;
            }
            event.preventDefault();
            event.dataTransfer.dropEffect = 'copy';
            zone.classList.add('is-drop-target');
        });
        zone.addEventListener('dragleave', () => zone.classList.remove('is-drop-target'));
        zone.addEventListener('drop', (event) => {
            event.preventDefault();
            zone.classList.remove('is-drop-target');
            shell.querySelectorAll('.is-dragging').forEach((item) => item.classList.remove('is-dragging'));
            const widgetType = event.dataTransfer.getData('application/x-sbp-widget-type');
            if (widgetType) {
                addWidgetToParent(widgetType, state.selectedId || '', 'end');
            }
        });
    });

    shell.querySelectorAll('[data-bp-field]').forEach((input) => {
        input.addEventListener('input', () => {
            const element = findElement(state.selectedId);
            if (!element) {
                return;
            }
            setPath(element, input.dataset.bpField, coerceFieldValue(input.dataset.bpField, input.value));
            markDirty();
            sendLivePreviewPatch(element, contentFieldFromPath(input.dataset.bpField), styleFieldFromPath(input.dataset.bpField));
        });
    });

    // Device mode logic changes the preview canvas width without changing public pages.
    shell.querySelectorAll('[data-bp-device]').forEach((button) => {
        button.addEventListener('click', () => {
            shell.dataset.device = button.dataset.bpDevice;
            shell.querySelectorAll('[data-bp-device]').forEach((item) => item.classList.toggle('is-active', item === button));
            if (previewNote) {
                previewNote.textContent = button.getAttribute('aria-label') || 'Preview';
            }
        });
    });

    if (jsonEl) {
        jsonEl.addEventListener('input', () => {
            state.dirty = true;
            setStatus('Unsaved', 'unsaved');
        });
    }

    shell.querySelectorAll('[data-bp-validate], [data-bp-validate-json-panel]').forEach((button) => {
        button.addEventListener('click', validateJson);
    });

    const refreshButton = shell.querySelector('[data-bp-refresh]');
    if (refreshButton) {
        refreshButton.addEventListener('click', refreshPreview);
    }

    const saveButton = shell.querySelector('[data-bp-save]');
    if (saveButton) {
        saveButton.addEventListener('click', savePrimaryAction);
    }

    shell.querySelectorAll('[data-bp-save-node]').forEach((button) => {
        button.addEventListener('click', saveSelectedNode);
    });

    const resetButton = shell.querySelector('[data-bp-reset-sample]');
    if (resetButton) {
        resetButton.addEventListener('click', resetSample);
    }

    const pageSelect = shell.querySelector('[data-bp-page-select]');
    if (pageSelect) {
        pageSelect.addEventListener('change', (event) => {
            window.location.href = '?page=' + encodeURIComponent(event.target.value);
        });
    }

    function isTrustedPreviewMessage(event) {
        if (!frame) {
            return false;
        }
        if (event.origin && event.origin !== window.location.origin) {
            return false;
        }
        return event.data && typeof event.data === 'object';
    }

    window.addEventListener('message', (event) => {
        if (!isTrustedPreviewMessage(event)) {
            return;
        }
        const data = event.data || {};
        if (data.type === 'sbp-preview-ready') {
            highlightPreviewNode(state.selectedId);
            return;
        }
        if (data.type === 'sbp-inline-field-updated') {
            if (typeof data.nodeId !== 'string' || typeof data.field !== 'string' || typeof data.value !== 'string') {
                return;
            }
            if (!/^[a-zA-Z0-9_-]{1,140}$/.test(data.nodeId) || !/^[a-zA-Z0-9_-]{1,80}$/.test(data.field)) {
                return;
            }
            const element = findElement(data.nodeId);
            if (!element || !updateElementContentField(element, data.field, data.value)) {
                return;
            }
            state.selectedId = data.nodeId;
            renderTree();
            fillFields(element);
            syncSidebarContentField(data.field, data.value);
            showTab('content');
            markDirty();
            return;
        }
        if (data.type !== 'sbp-node-selected' || typeof data.nodeId !== 'string') {
            return;
        }
        if (!/^[a-zA-Z0-9_-]{1,140}$/.test(data.nodeId)) {
            return;
        }
        selectElement(data.nodeId, { highlight: false });
    });

    if (frame) {
        frame.addEventListener('load', () => highlightPreviewNode(state.selectedId));
    }

    if (parseJson()) {
        state.selectedId = (state.data.tree && state.data.tree.id) || state.selectedId;
        renderTree();
        fillFields(findElement(state.selectedId));
        updateStorageLabel();
    }

    function highlightPreviewNode(id) {
        if (!frame || !frame.contentWindow || !id) {
            return;
        }
        frame.contentWindow.postMessage({ type: 'sbp-node-highlight', nodeId: id }, window.location.origin);
    }

    function sendLivePreviewPatch(element, field, styleField) {
        if (!frame || !frame.contentWindow || !element) {
            return;
        }
        const content = (element.settings && element.settings.content) || {};
        const style = (element.settings && element.settings.style) || {};
        const patchContent = field && Object.prototype.hasOwnProperty.call(content, field)
            ? { [field]: content[field] }
            : content;
        const patchStyle = styleField && Object.prototype.hasOwnProperty.call(style, styleField)
            ? { [styleField]: style[styleField] }
            : {};
        frame.contentWindow.postMessage({
            type: 'sbp-apply-preview-patch',
            nodeId: element.id || '',
            nodeType: element.type || '',
            patch: { content: patchContent, style: patchStyle },
            content: patchContent,
            style: patchStyle,
            name: element.name || ''
        }, window.location.origin);
    }

    function initBuilderProPreviewDocument() {
        const root = document.querySelector('.sbp-rendered-page') || document.body;
        const safeOrigin = window.location.origin && window.location.origin !== 'null' ? window.location.origin : '*';

        function editableTargetFromEvent(event) {
            if (!(event.target instanceof Element)) {
                return null;
            }
            const target = event.target.closest('[data-sbp-inline-editable="1"], [data-sbp-editable="1"], [data-sbp-node-id]');
            if (!target || !root.contains(target) || !target.dataset.sbpNodeId) {
                const owner = target ? target.closest('[data-sbp-node-id]') : null;
                return owner && root.contains(owner) ? owner : null;
            }
            return target.dataset.sbpNodeId ? target : target.closest('[data-sbp-node-id]');
        }

        function nodeOwner(target) {
            return target ? target.closest('[data-sbp-node-id]') : null;
        }

        function fieldTargetFromEvent(event) {
            if (!(event.target instanceof Element)) {
                return null;
            }
            const fieldTarget = event.target.closest('[data-sbp-inline-editable="1"][data-sbp-content-field]');
            return fieldTarget && root.contains(fieldTarget) ? fieldTarget : null;
        }

        function fieldAllowsLineBreaks(fieldTarget) {
            const owner = nodeOwner(fieldTarget);
            const type = owner ? (owner.dataset.sbpNodeType || '') : '';
            const field = fieldTarget ? (fieldTarget.dataset.sbpContentField || '') : '';
            return ['text', 'body', 'answer'].includes(field) && ['text', 'dynamic_text', 'faq'].includes(type);
        }

        function fieldValue(fieldTarget) {
            return (fieldTarget.innerText || fieldTarget.textContent || '').replace(/\u00a0/g, ' ').trim();
        }

        function postInlineUpdate(fieldTarget) {
            const owner = nodeOwner(fieldTarget);
            if (!owner || !fieldTarget.dataset.sbpContentField) {
                return;
            }
            window.parent.postMessage({
                type: 'sbp-inline-field-updated',
                nodeId: owner.dataset.sbpNodeId || '',
                nodeType: owner.dataset.sbpNodeType || '',
                nodeName: owner.dataset.sbpNodeName || '',
                field: fieldTarget.dataset.sbpContentField || '',
                value: fieldValue(fieldTarget)
            }, safeOrigin);
        }

        function focusEditableField(fieldTarget) {
            if (!fieldTarget || fieldTarget.getAttribute('contenteditable') === 'true') {
                return;
            }
            fieldTarget.setAttribute('contenteditable', 'true');
            fieldTarget.setAttribute('spellcheck', 'false');
            fieldTarget.classList.add('sbp-inline-editing');
            const selection = window.getSelection();
            if (!selection) {
                return;
            }
            const range = document.createRange();
            range.selectNodeContents(fieldTarget);
            range.collapse(false);
            selection.removeAllRanges();
            selection.addRange(range);
            fieldTarget.focus({ preventScroll: true });
        }

        function postSelection(target) {
            if (!target || !target.dataset.sbpNodeId) {
                return;
            }
            window.parent.postMessage({
                type: 'sbp-node-selected',
                nodeId: target.dataset.sbpNodeId || '',
                nodeType: target.dataset.sbpNodeType || '',
                nodeName: target.dataset.sbpNodeName || ''
            }, safeOrigin);
        }

        function highlight(nodeId) {
            document.querySelectorAll('.sbp-selected').forEach((item) => item.classList.remove('sbp-selected'));
            if (!nodeId) {
                return;
            }
            const selected = document.querySelector('[data-sbp-node-id="' + escapeCssIdentifier(nodeId) + '"]');
            if (selected) {
                selected.classList.add('sbp-selected');
                selected.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            }
        }

        function safePreviewMediaPath(value) {
            return typeof value === 'string' && /^\/[a-zA-Z0-9_\/.-]+\.(?:jpg|jpeg|png|webp|gif)$/.test(value) && !value.includes('..') && !value.includes('\\');
        }

        function applyStylePatch(selected, style) {
            const cssMap = {
                width: 'width',
                max_width: 'maxWidth',
                height: 'height',
                object_fit: 'objectFit',
                background_size: 'backgroundSize',
                background_position: 'backgroundPosition',
                background_repeat: 'backgroundRepeat',
                background_color: 'backgroundColor',
                color: 'color',
                border_radius: 'borderRadius',
                radius: 'borderRadius',
                gap: 'gap'
            };
            Object.keys(style || {}).forEach((field) => {
                const value = style[field] == null ? '' : String(style[field]);
                if (field === 'background_image') {
                    selected.style.backgroundImage = safePreviewMediaPath(value) ? 'url("' + value.replace(/"/g, '') + '")' : '';
                    return;
                }
                const cssProperty = cssMap[field];
                if (cssProperty) {
                    selected.style[cssProperty] = value;
                }
            });
        }

        function patchNode(data) {
            const selected = document.querySelector('[data-sbp-node-id="' + escapeCssIdentifier(data.nodeId || '') + '"]');
            if (!selected) {
                return;
            }
            const content = (data.patch && data.patch.content) || data.content || {};
            const style = (data.patch && data.patch.style) || data.style || {};
            applyStylePatch(selected, style);
            Object.keys(content).forEach((field) => {
                const fieldEl = selected.querySelector('[data-sbp-content-field="' + escapeCssIdentifier(field) + '"]');
                if (fieldEl && field !== 'image_path' && field !== 'alt_text') {
                    fieldEl.textContent = content[field] == null ? '' : String(content[field]);
                }
            });
            if (data.nodeType === 'image' && content.image_path) {
                selected.setAttribute('src', content.image_path);
                selected.setAttribute('alt', content.alt_text || '');
                return;
            }
            if (data.nodeType === 'logo') {
                if (content.url) {
                    selected.setAttribute('href', content.url);
                }
                const img = selected.querySelector('img');
                if (img && content.image_path) {
                    img.setAttribute('src', content.image_path);
                    img.setAttribute('alt', content.alt_text || '');
                }
                return;
            }
            if (data.nodeType === 'button' || data.nodeType === 'nav_item' || data.nodeType === 'social_link' || data.nodeType === 'link') {
                const url = content.button_url || content.url || '';
                if (url) {
                    selected.setAttribute('href', url);
                }
                return;
            }
        }

        root.addEventListener('click', (event) => {
            const target = editableTargetFromEvent(event);
            if (!target) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            postSelection(target);
            const owner = nodeOwner(target) || target;
            highlight(owner.dataset.sbpNodeId || '');
            const fieldTarget = fieldTargetFromEvent(event);
            if (fieldTarget) {
                focusEditableField(fieldTarget);
            }
        }, true);

        root.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }
            const interactive = event.target.closest('a, button, input, textarea, select, label');
            if (interactive && root.contains(interactive)) {
                event.preventDefault();
            }
        }, false);

        document.addEventListener('submit', (event) => {
            event.preventDefault();
            event.stopPropagation();
        }, true);

        root.addEventListener('input', (event) => {
            const fieldTarget = fieldTargetFromEvent(event);
            if (!fieldTarget) {
                return;
            }
            postInlineUpdate(fieldTarget);
        }, true);

        root.addEventListener('keydown', (event) => {
            const fieldTarget = fieldTargetFromEvent(event);
            if (!fieldTarget) {
                return;
            }
            if (event.key === 'Enter' && !fieldAllowsLineBreaks(fieldTarget)) {
                event.preventDefault();
                fieldTarget.blur();
            }
        }, true);

        root.addEventListener('paste', (event) => {
            const fieldTarget = fieldTargetFromEvent(event);
            if (!fieldTarget) {
                return;
            }
            event.preventDefault();
            const text = (event.clipboardData || window.clipboardData).getData('text/plain');
            document.execCommand('insertText', false, text);
        }, true);

        window.addEventListener('message', (event) => {
            if (event.origin && event.origin !== window.location.origin) {
                return;
            }
            const data = event.data || {};
            if (data.type === 'sbp-node-highlight') {
                highlight(String(data.nodeId || ''));
            }
            if (data.type === 'sbp-apply-preview-patch' || data.type === 'sbp-node-live-patch') {
                patchNode(data);
            }
        });

        window.parent.postMessage({ type: 'sbp-preview-ready' }, safeOrigin);
    }
})();
