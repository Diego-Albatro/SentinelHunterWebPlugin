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
        activeDevice: 'desktop',
        activeDragWidgetType: '',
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
    const styleEmpty = shell.querySelector('[data-bp-style-empty]');
    const selectedDropZone = shell.querySelector('[data-bp-selected-drop-zone]');
    const mediaListEl = shell.querySelector('[data-bp-media-list]');
    const mediaMessageEl = shell.querySelector('[data-bp-media-message]');
    const imageControls = shell.querySelector('[data-bp-image-controls]');
    const selectedImagePreview = shell.querySelector('[data-bp-selected-image-preview]');
    const backgroundControls = shell.querySelector('[data-bp-background-controls]');
    const uploadInput = shell.querySelector('[data-bp-upload-input]');
    const mediaPicker = document.querySelector('[data-bp-media-picker]');
    const mediaPickerGrid = document.querySelector('[data-bp-media-picker-grid]');
    const mediaPickerMessage = document.querySelector('[data-bp-media-picker-message]');
    const mediaPickerContext = document.querySelector('[data-bp-media-picker-context]');
    const mediaSearch = document.querySelector('[data-bp-media-search]');
    const deleteNodeButtons = shell.querySelectorAll('[data-bp-delete-node]');
    let mediaLoaded = false;
    let mediaItems = [];
    let currentMediaMode = 'image';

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
        const match = String(path || '').match(/^settings(?:\.responsive\.(?:desktop|tablet|mobile))?\.style\.([a-zA-Z0-9_-]+)/);
        return match ? match[1] : '';
    }

    function advancedFieldFromPath(path) {
        const match = String(path || '').match(/^settings(?:\.responsive\.(?:desktop|tablet|mobile))?\.advanced\.([a-zA-Z0-9_-]+)/);
        return match ? match[1] : '';
    }

    function isStyleInspectorInput(input) {
        return Boolean(input && input.closest('[data-bp-tab="style"]'));
    }

    function fieldPathForInput(input) {
        const path = input && input.dataset ? (input.dataset.bpField || '') : '';
        if (!isStyleInspectorInput(input) || state.activeDevice === 'desktop') {
            return path;
        }
        if (path.startsWith('settings.style.')) {
            return 'settings.responsive.' + state.activeDevice + '.style.' + path.slice('settings.style.'.length);
        }
        if (path.startsWith('settings.advanced.')) {
            return 'settings.responsive.' + state.activeDevice + '.advanced.' + path.slice('settings.advanced.'.length);
        }
        return path;
    }

    function settingsSourceForPath(element, path) {
        element.settings = element.settings && typeof element.settings === 'object' && !Array.isArray(element.settings) ? element.settings : {};
        const match = String(path || '').match(/^settings\.responsive\.(desktop|tablet|mobile)\./);
        if (!match) {
            return element.settings;
        }
        const device = match[1];
        element.settings.responsive = element.settings.responsive && typeof element.settings.responsive === 'object' && !Array.isArray(element.settings.responsive) ? element.settings.responsive : {};
        element.settings.responsive[device] = element.settings.responsive[device] && typeof element.settings.responsive[device] === 'object' && !Array.isArray(element.settings.responsive[device]) ? element.settings.responsive[device] : {};
        return element.settings.responsive[device];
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
                advanced: settings.advanced || {},
                responsive: settings.responsive || {}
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
            selectedMeta.textContent = element ? ((element.type || '') + ' / ' + (element.id || '') + ' / ' + state.activeDevice) : 'Select from Navigator or click the canvas to edit content.';
        }
        shell.querySelectorAll('[data-bp-field]').forEach((input) => {
            input.value = element ? normalizeFieldValue(getPath(element, fieldPathForInput(input))) : '';
        });
        updateContentFieldVisibility(element);
        if (responsiveEl) {
            responsiveEl.value = element && element.settings ? JSON.stringify(element.settings.responsive || {}, null, 2) : '';
        }
        updateSelectedDropZone(element);
        updateDeleteControls(element);
        updateMediaControlState(element);
        updateStyleControlState(element);
    }

    function nodeCanBeDeleted(element) {
        if (!element || !element.id || !state.data.tree) {
            return false;
        }
        if (element.id === state.data.tree.id) {
            return false;
        }
        return !['global_header', 'global_footer'].includes(element.type || '');
    }

    function updateDeleteControls(element) {
        deleteNodeButtons.forEach((button) => {
            button.disabled = !nodeCanBeDeleted(element);
            button.title = button.disabled ? 'Select a page-content block to delete.' : 'Delete this block';
        });
    }

    function nodeSupportsImageControls(element) {
        return Boolean(element && ['image', 'logo'].includes(element.type || ''));
    }

    function nodeSupportsBackgroundControls(element) {
        return Boolean(element && ['page_content', 'section', 'container', 'column', 'grid', 'footer_column'].includes(element.type || ''));
    }

    function safeMediaPath(value) {
        return typeof value === 'string' && /^\/[a-zA-Z0-9_\/.-]+\.(?:jpg|jpeg|png|webp|gif)$/.test(value) && !value.includes('..') && !value.includes('\\');
    }

    function updateMediaControlState(element) {
        const showImage = nodeSupportsImageControls(element);
        const showBackground = nodeSupportsBackgroundControls(element);
        if (imageControls) {
            imageControls.hidden = !showImage;
        }
        if (backgroundControls) {
            backgroundControls.hidden = !showBackground;
        }
        if (!selectedImagePreview) {
            return;
        }
        const path = element ? String(getPath(element, 'settings.content.image_path') || '') : '';
        const alt = element ? String(getPath(element, 'settings.content.alt_text') || element.name || 'Selected image') : 'Choose image';
        if (showImage && safeMediaPath(path)) {
            selectedImagePreview.innerHTML = '<img src="' + escapeHtml(path) + '" alt="' + escapeHtml(alt) + '" loading="lazy"><code>' + escapeHtml(path) + '</code>';
        } else if (showImage) {
            selectedImagePreview.innerHTML = '<span>Choose image</span><small>No image selected for this block.</small>';
        } else {
            selectedImagePreview.innerHTML = '<span>Select an image block</span>';
        }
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

    function updateStyleControlState(element) {
        if (!styleEmpty) {
            return;
        }
        const type = element && element.type ? element.type : '';
        styleEmpty.hidden = Boolean(type && type !== 'page');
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

    async function loadMedia(force) {
        if (mediaLoaded && !force) {
            renderMedia(mediaItems);
            renderMediaPicker(mediaItems);
            return;
        }
        if (mediaMessageEl) {
            mediaMessageEl.textContent = 'Loading media library...';
        }
        if (mediaPickerMessage) {
            mediaPickerMessage.textContent = 'Loading media library...';
        }
        const result = await api('list_media', { page: state.page });
        mediaLoaded = true;
        if (!result.ok) {
            if (mediaMessageEl) {
                mediaMessageEl.textContent = result.message || 'Media library is unavailable.';
            }
            if (mediaPickerMessage) {
                mediaPickerMessage.textContent = result.message || 'Media library is unavailable.';
            }
            return;
        }
        mediaItems = result.media || [];
        renderMedia(mediaItems);
        renderMediaPicker(mediaItems);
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
            card.innerHTML = mediaCardHtml(asset, true);
            card.querySelector('[data-bp-set-media-image]').addEventListener('click', () => applyMediaToSelected(asset, 'image'));
            card.querySelector('[data-bp-set-media-background]').addEventListener('click', () => applyMediaToSelected(asset, 'background'));
            mediaListEl.appendChild(card);
        });
    }

    function mediaCardHtml(asset, includeDualActions) {
        const path = asset.file_path || asset.path || '';
        const title = asset.title || asset.original_name || path || 'Media asset';
        const alt = asset.alt_text || title;
        const actions = includeDualActions
            ? '<div class="sbp-media-actions"><button type="button" data-bp-set-media-image>Set as image</button><button type="button" data-bp-set-media-background>Set as background</button></div>'
            : '<div class="sbp-media-actions"><button type="button" data-bp-pick-media>Select image</button></div>';
        return '<img src="' + escapeHtml(path) + '" alt="' + escapeHtml(alt) + '" loading="lazy">'
            + '<strong>' + escapeHtml(title) + '</strong>'
            + '<small>' + escapeHtml(asset.category || 'misc') + '</small>'
            + '<code>' + escapeHtml(path) + '</code>'
            + actions;
    }

    function filteredMediaItems() {
        const needle = mediaSearch ? mediaSearch.value.trim().toLowerCase() : '';
        if (!needle) {
            return mediaItems;
        }
        return mediaItems.filter((asset) => {
            const haystack = [
                asset.title,
                asset.original_name,
                asset.file_path || asset.path,
                asset.category,
                asset.alt_text
            ].join(' ').toLowerCase();
            return haystack.includes(needle);
        });
    }

    function renderMediaPicker(media) {
        if (!mediaPickerGrid) {
            return;
        }
        const items = mediaSearch ? filteredMediaItems() : media;
        mediaPickerGrid.innerHTML = '';
        if (mediaPickerMessage) {
            mediaPickerMessage.textContent = items.length ? 'Select an image to apply to the selected element.' : 'No matching uploaded media found.';
        }
        items.forEach((asset) => {
            const card = document.createElement('article');
            card.className = 'sbp-media-picker-card';
            card.innerHTML = mediaCardHtml(asset, false);
            const button = card.querySelector('[data-bp-pick-media]');
            if (button) {
                button.textContent = currentMediaMode === 'background' ? 'Set as background' : 'Set as image';
                button.addEventListener('click', () => applyMediaToSelected(asset, currentMediaMode));
            }
            mediaPickerGrid.appendChild(card);
        });
    }

    function openMediaPicker(mode) {
        const element = findElement(state.selectedId);
        currentMediaMode = mode === 'background' ? 'background' : 'image';
        if (!element) {
            setStatus('Select an element first', 'error');
            return;
        }
        if (currentMediaMode === 'image' && !nodeSupportsImageControls(element)) {
            setStatus('Select an image or logo block first', 'error');
            return;
        }
        if (currentMediaMode === 'background' && !nodeSupportsBackgroundControls(element)) {
            setStatus('Select a section or container first', 'error');
            return;
        }
        if (mediaPicker) {
            mediaPicker.hidden = false;
            mediaPicker.setAttribute('aria-hidden', 'false');
        }
        if (mediaPickerContext) {
            mediaPickerContext.textContent = currentMediaMode === 'background'
                ? 'Choose an uploaded image for the selected background.'
                : 'Choose an uploaded image for the selected image block.';
        }
        loadMedia(false);
        renderMediaPicker(mediaItems);
        if (mediaSearch) {
            mediaSearch.focus({ preventScroll: true });
        }
    }

    function closeMediaPicker() {
        if (!mediaPicker) {
            return;
        }
        mediaPicker.hidden = true;
        mediaPicker.setAttribute('aria-hidden', 'true');
    }

    function applyMediaToSelected(asset, mode) {
        const element = findElement(state.selectedId);
        const path = asset && (asset.file_path || asset.path || '');
        if (!element || !path) {
            setStatus('Select an element first', 'error');
            return;
        }
        if (mode === 'background') {
            if (!nodeSupportsBackgroundControls(element)) {
                setStatus('Select a section or container for background media', 'error');
                return;
            }
            updateElementStyleField(element, 'background_image', path);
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
            closeMediaPicker();
            return;
        }

        if (!nodeSupportsImageControls(element)) {
            setStatus('Select an image block first', 'error');
            return;
        }
        updateElementContentField(element, 'image_path', path);
        if (asset.alt_text && !getPath(element, 'settings.content.alt_text')) {
            updateElementContentField(element, 'alt_text', asset.alt_text);
        }
        markDirty();
        fillFields(element);
        sendLivePreviewPatch(element, 'image_path', '');
        showTab('content');
        closeMediaPicker();
    }

    function clearSelectedImage() {
        const element = findElement(state.selectedId);
        if (!nodeSupportsImageControls(element)) {
            setStatus('Select an image block first', 'error');
            return;
        }
        const content = ensureContent(element);
        content.image_path = '';
        markDirty();
        fillFields(element);
        sendLivePreviewPatch(element, 'image_path', '');
    }

    function clearSelectedBackground() {
        const element = findElement(state.selectedId);
        if (!nodeSupportsBackgroundControls(element)) {
            setStatus('Select a section or container first', 'error');
            return;
        }
        const style = ensureStyle(element);
        style.background_image = '';
        sendLivePreviewPatch(element, '', 'background_image');
        delete style.background_image;
        markDirty();
        fillFields(element);
    }

    async function uploadSelectedMedia(file) {
        const element = findElement(state.selectedId);
        if (!nodeSupportsImageControls(element)) {
            setStatus('Select an image block first', 'error');
            return;
        }
        if (!file) {
            return;
        }
        if (!/\.(?:jpe?g|png|webp)$/i.test(file.name || '')) {
            setStatus('Upload rejected: Only JPG, JPEG, PNG, and WebP images are allowed.', 'error');
            return;
        }
        if (file.size <= 0 || file.size > 5 * 1024 * 1024) {
            setStatus('Upload rejected: image must be 5MB or smaller', 'error');
            return;
        }

        const content = ensureContent(element);
        const formData = new FormData();
        formData.set('action', 'upload_media');
        formData.set('csrf_token', state.csrf);
        formData.set('slug', state.page);
        formData.set('category', 'pages');
        formData.set('alt_text', content.alt_text || element.name || 'Builder image');
        formData.set('media_file', file);

        setStatus('Uploading image', 'saving');
        let result = null;
        try {
            const response = await fetch(state.apiUrl, {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: formData
            });
            result = await response.json();
        } catch (error) {
            setStatus('Upload failed', 'error');
            return;
        }
        if (!result || !result.ok || !result.media) {
            setStatus((result && result.message) || 'Upload rejected', 'error');
            return;
        }

        mediaLoaded = false;
        await loadMedia(true);
        applyMediaToSelected(result.media, 'image');
        setStatus('Unsaved', 'unsaved');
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

    async function deleteSelectedNode() {
        if (!parseJson()) {
            return;
        }
        const element = findElement(state.selectedId);
        if (!nodeCanBeDeleted(element)) {
            setStatus('This block cannot be deleted', 'error');
            return;
        }
        if (!window.confirm('Delete this block?')) {
            return;
        }
        setStatus('Saving', 'saving');
        const result = await api('delete_node', {
            page: state.page,
            node_id: state.selectedId
        });
        if (!result.ok) {
            setStatus(result.message || 'Block could not be deleted', 'error');
            return;
        }
        if (result.page) {
            state.data = result.page;
        }
        state.dirty = false;
        state.storageState = result.storage_state || 'storage_ready';
        state.sourceLabel = result.source_label || state.sourceLabel;
        state.selectedId = result.next_node_id || (state.data.tree && state.data.tree.id) || null;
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

    async function addWidgetAtCanvasTarget(widgetType, targetNodeId, placement) {
        if (!parseJson()) {
            return;
        }
        if (!/^[a-zA-Z0-9_-]{1,80}$/.test(String(widgetType || '')) || !/^[a-zA-Z0-9_-]{1,140}$/.test(String(targetNodeId || ''))) {
            setStatus('Invalid canvas drop', 'error');
            return;
        }
        if (!['inside', 'before', 'after'].includes(String(placement || ''))) {
            setStatus('Invalid canvas placement', 'error');
            return;
        }
        setStatus('Saving', 'saving');
        const result = await api('add_node', {
            page: state.page,
            slug: state.page,
            widget_type: widgetType,
            target_node_id: targetNodeId,
            placement
        });
        if (!result.ok) {
            setStatus(result.message || 'Invalid canvas drop', 'error');
            return;
        }
        if (result.page) {
            state.data = result.page;
        }
        state.dirty = false;
        state.selectedId = result.node_id || (result.node && result.node.id) || state.selectedId;
        state.storageState = result.storage_state || 'storage_ready';
        state.sourceLabel = result.source_label || state.sourceLabel;
        updateStorageLabel();
        syncJson();
        renderTree();
        fillFields(findElement(state.selectedId));
        showTab('content');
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
            state.activeDragWidgetType = card.dataset.sbpWidgetType || '';
            event.dataTransfer.effectAllowed = 'copy';
            event.dataTransfer.setData('application/x-sbp-widget-type', state.activeDragWidgetType);
            event.dataTransfer.setData('text/plain', state.activeDragWidgetType);
            card.classList.add('is-dragging');
            shell.classList.add('is-widget-dragging');
            notifyPreviewDrag('sbp-drag-start', state.activeDragWidgetType);
        });
        card.addEventListener('dragend', () => {
            state.activeDragWidgetType = '';
            card.classList.remove('is-dragging');
            shell.classList.remove('is-widget-dragging');
            notifyPreviewDrag('sbp-drag-end', '');
        });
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
            const path = fieldPathForInput(input);
            setPath(element, path, coerceFieldValue(path, input.value));
            markDirty();
            sendLivePreviewPatch(element, contentFieldFromPath(path), styleFieldFromPath(path), advancedFieldFromPath(path), path);
        });
    });

    // Device mode logic changes the preview canvas width without changing public pages.
    shell.querySelectorAll('[data-bp-device]').forEach((button) => {
        button.addEventListener('click', () => {
            state.activeDevice = button.dataset.bpDevice || 'desktop';
            shell.dataset.device = state.activeDevice;
            shell.querySelectorAll('[data-bp-device]').forEach((item) => item.classList.toggle('is-active', item === button));
            if (previewNote) {
                previewNote.textContent = button.getAttribute('aria-label') || 'Preview';
            }
            fillFields(findElement(state.selectedId));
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

    deleteNodeButtons.forEach((button) => {
        button.addEventListener('click', deleteSelectedNode);
    });

    shell.querySelectorAll('[data-bp-open-media-picker]').forEach((button) => {
        button.addEventListener('click', () => openMediaPicker(button.dataset.bpMediaMode || 'image'));
    });

    shell.querySelectorAll('[data-bp-clear-image]').forEach((button) => {
        button.addEventListener('click', clearSelectedImage);
    });

    shell.querySelectorAll('[data-bp-clear-background]').forEach((button) => {
        button.addEventListener('click', clearSelectedBackground);
    });

    shell.querySelectorAll('[data-bp-upload-trigger]').forEach((button) => {
        button.addEventListener('click', () => {
            currentMediaMode = 'image';
            if (uploadInput) {
                uploadInput.value = '';
                uploadInput.click();
            }
        });
    });

    if (uploadInput) {
        uploadInput.addEventListener('change', () => {
            const file = uploadInput.files && uploadInput.files[0] ? uploadInput.files[0] : null;
            uploadSelectedMedia(file);
        });
    }

    if (mediaPicker) {
        mediaPicker.addEventListener('click', (event) => {
            if (event.target === mediaPicker) {
                closeMediaPicker();
            }
        });
    }

    document.querySelectorAll('[data-bp-media-picker-close]').forEach((button) => {
        button.addEventListener('click', closeMediaPicker);
    });

    if (mediaSearch) {
        mediaSearch.addEventListener('input', () => renderMediaPicker(mediaItems));
    }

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
            if (state.activeDragWidgetType) {
                notifyPreviewDrag('sbp-drag-start', state.activeDragWidgetType);
            }
            return;
        }
        if (data.type === 'sbp-widget-dropped') {
            if (typeof data.widgetType !== 'string' || typeof data.targetNodeId !== 'string' || typeof data.placement !== 'string') {
                return;
            }
            state.activeDragWidgetType = '';
            notifyPreviewDrag('sbp-drag-end', '');
            shell.classList.remove('is-widget-dragging');
            shell.querySelectorAll('.is-dragging').forEach((item) => item.classList.remove('is-dragging'));
            addWidgetAtCanvasTarget(data.widgetType, data.targetNodeId, data.placement);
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

    function notifyPreviewDrag(type, widgetType) {
        if (!frame || !frame.contentWindow) {
            return;
        }
        frame.contentWindow.postMessage({ type, widgetType: widgetType || '' }, window.location.origin);
    }

    function sendLivePreviewPatch(element, field, styleField, advancedField, sourcePath) {
        if (!frame || !frame.contentWindow || !element) {
            return;
        }
        const sourceSettings = settingsSourceForPath(element, sourcePath || '');
        const content = (sourceSettings && sourceSettings.content) || ((element.settings && element.settings.content) || {});
        const style = (sourceSettings && sourceSettings.style) || {};
        const advanced = (sourceSettings && sourceSettings.advanced) || {};
        const patchContent = field && Object.prototype.hasOwnProperty.call(content, field)
            ? { [field]: content[field] }
            : content;
        const patchStyle = styleField && Object.prototype.hasOwnProperty.call(style, styleField)
            ? { [styleField]: style[styleField] }
            : {};
        const patchAdvanced = advancedField && Object.prototype.hasOwnProperty.call(advanced, advancedField)
            ? { [advancedField]: advanced[advancedField] }
            : {};
        frame.contentWindow.postMessage({
            type: 'sbp-apply-preview-patch',
            nodeId: element.id || '',
            nodeType: element.type || '',
            patch: { content: patchContent, style: patchStyle, advanced: patchAdvanced },
            content: patchContent,
            style: patchStyle,
            advanced: patchAdvanced,
            device: state.activeDevice,
            name: element.name || ''
        }, window.location.origin);
    }

    function initBuilderProPreviewDocument() {
        const root = document.querySelector('.sbp-rendered-page') || document.body;
        const safeOrigin = window.location.origin && window.location.origin !== 'null' ? window.location.origin : '*';
        let activeCanvasDragWidget = '';
        let activeDropTarget = null;
        let activeDropPlacement = '';
        const dropIndicator = document.createElement('div');
        dropIndicator.className = 'sbp-canvas-drop-indicator';
        dropIndicator.setAttribute('aria-hidden', 'true');
        dropIndicator.innerHTML = '<span></span>';
        document.body.appendChild(dropIndicator);

        function clearCanvasDropIndicator() {
            if (activeDropTarget) {
                activeDropTarget.classList.remove('sbp-canvas-drop-before', 'sbp-canvas-drop-inside', 'sbp-canvas-drop-after');
            }
            activeDropTarget = null;
            activeDropPlacement = '';
            dropIndicator.classList.remove('is-active', 'is-before', 'is-inside', 'is-after');
            dropIndicator.removeAttribute('style');
        }

        function widgetTypeFromDragEvent(event) {
            if (activeCanvasDragWidget) {
                return activeCanvasDragWidget;
            }
            if (!event.dataTransfer) {
                return '';
            }
            return event.dataTransfer.getData('application/x-sbp-widget-type') || event.dataTransfer.getData('text/plain') || '';
        }

        function canvasTargetFromEvent(event) {
            if (!(event.target instanceof Element)) {
                return null;
            }
            const target = event.target.closest('[data-sbp-node-id]');
            return target && root.contains(target) ? target : null;
        }

        function placementFromPointer(event, target) {
            const rect = target.getBoundingClientRect();
            const height = Math.max(rect.height, 1);
            const ratio = (event.clientY - rect.top) / height;
            if (ratio <= 0.25) {
                return 'before';
            }
            if (ratio >= 0.75) {
                return 'after';
            }
            return 'inside';
        }

        function canvasDropResolution(event) {
            const target = canvasTargetFromEvent(event);
            if (!target) {
                return null;
            }
            const placement = placementFromPointer(event, target);
            if (placement === 'inside' && target.dataset.sbpDropTarget !== '1') {
                const parentDropTarget = target.parentElement ? target.parentElement.closest('[data-sbp-drop-target="1"]') : null;
                if (parentDropTarget && root.contains(parentDropTarget)) {
                    return { target: parentDropTarget, placement: 'inside' };
                }
            }

            return { target, placement };
        }

        function showCanvasDropIndicator(event, target, placement) {
            if (activeDropTarget && activeDropTarget !== target) {
                activeDropTarget.classList.remove('sbp-canvas-drop-before', 'sbp-canvas-drop-inside', 'sbp-canvas-drop-after');
            }
            activeDropTarget = target;
            activeDropPlacement = placement;
            target.classList.remove('sbp-canvas-drop-before', 'sbp-canvas-drop-inside', 'sbp-canvas-drop-after');
            target.classList.add('sbp-canvas-drop-' + placement);

            const rect = target.getBoundingClientRect();
            const scrollTop = window.scrollY || document.documentElement.scrollTop || 0;
            const scrollLeft = window.scrollX || document.documentElement.scrollLeft || 0;
            const label = placement === 'inside' ? 'Drop inside' : (placement === 'before' ? 'Drop before' : 'Drop after');
            dropIndicator.querySelector('span').textContent = label;
            dropIndicator.className = 'sbp-canvas-drop-indicator is-active is-' + placement;
            if (placement === 'inside') {
                dropIndicator.style.left = (rect.left + scrollLeft) + 'px';
                dropIndicator.style.top = (rect.top + scrollTop) + 'px';
                dropIndicator.style.width = rect.width + 'px';
                dropIndicator.style.height = rect.height + 'px';
            } else {
                dropIndicator.style.left = (rect.left + scrollLeft) + 'px';
                dropIndicator.style.top = ((placement === 'before' ? rect.top : rect.bottom) + scrollTop - 2) + 'px';
                dropIndicator.style.width = rect.width + 'px';
                dropIndicator.style.height = '4px';
            }
        }

        function handleCanvasDragOver(event) {
            const widgetType = widgetTypeFromDragEvent(event);
            if (!widgetType) {
                return;
            }
            const resolution = canvasDropResolution(event);
            if (!resolution) {
                clearCanvasDropIndicator();
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'copy';
            }
            showCanvasDropIndicator(event, resolution.target, resolution.placement);
        }

        function handleCanvasDrop(event) {
            const widgetType = widgetTypeFromDragEvent(event);
            const resolution = canvasDropResolution(event);
            const target = (resolution && resolution.target) || activeDropTarget;
            if (!widgetType || !target || !target.dataset.sbpNodeId) {
                clearCanvasDropIndicator();
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            const placement = (resolution && resolution.placement) || activeDropPlacement || placementFromPointer(event, target);
            window.parent.postMessage({
                type: 'sbp-widget-dropped',
                widgetType,
                targetNodeId: target.dataset.sbpNodeId || '',
                targetNodeType: target.dataset.sbpNodeType || '',
                placement
            }, safeOrigin);
            activeCanvasDragWidget = '';
            root.classList.remove('is-canvas-dragging');
            clearCanvasDropIndicator();
        }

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
                display: 'display',
                flex_direction: 'flexDirection',
                justify_content: 'justifyContent',
                align_items: 'alignItems',
                width: 'width',
                max_width: 'maxWidth',
                height: 'height',
                aspect_ratio: 'aspectRatio',
                grid_template_columns: 'gridTemplateColumns',
                object_fit: 'objectFit',
                background_size: 'backgroundSize',
                background_position: 'backgroundPosition',
                background_repeat: 'backgroundRepeat',
                background_color: 'backgroundColor',
                color: 'color',
                text_align: 'textAlign',
                text_transform: 'textTransform',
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
                if (field === 'typography' && style[field] && typeof style[field] === 'object') {
                    const typographyMap = {
                        family: 'fontFamily',
                        size: 'fontSize',
                        weight: 'fontWeight',
                        line_height: 'lineHeight',
                        letter_spacing: 'letterSpacing'
                    };
                    Object.keys(typographyMap).forEach((key) => {
                        if (Object.prototype.hasOwnProperty.call(style[field], key)) {
                            selected.style[typographyMap[key]] = style[field][key] == null ? '' : String(style[field][key]);
                        }
                    });
                }
                if (field === 'border') {
                    if (value === 'none') {
                        selected.style.border = 'none';
                    } else if (style[field] && typeof style[field] === 'object') {
                        const border = style[field];
                        selected.style.border = [
                            border.width || '1px',
                            border.style || 'solid',
                            border.color || '#ffffff'
                        ].join(' ');
                    }
                }
                if (field === 'shadow') {
                    const preset = style[field] && typeof style[field] === 'object' ? (style[field].preset || '') : value;
                    const shadows = {
                        none: 'none',
                        soft: '0 18px 50px rgba(0,0,0,0.22)',
                        medium: '0 24px 64px rgba(0,0,0,0.32)',
                        glow: '0 0 36px rgba(255,37,37,0.28)',
                        red_glow: '0 0 0 1px rgba(255,37,37,0.22),0 22px 70px rgba(255,37,37,0.26)',
                        deep: '0 28px 80px rgba(0,0,0,0.38)'
                    };
                    selected.style.boxShadow = shadows[preset] || '';
                }
            });
        }

        function applyAdvancedPatch(selected, advanced) {
            Object.keys(advanced || {}).forEach((field) => {
                const value = advanced[field];
                if (field !== 'margin' && field !== 'padding') {
                    return;
                }
                if (typeof value === 'string') {
                    selected.style[field] = value;
                    return;
                }
                if (value && typeof value === 'object') {
                    ['top', 'right', 'bottom', 'left'].forEach((side) => {
                        if (Object.prototype.hasOwnProperty.call(value, side)) {
                            selected.style[field + side.charAt(0).toUpperCase() + side.slice(1)] = value[side] == null ? '' : String(value[side]);
                        }
                    });
                }
            });
        }

        function imagePlaceholderHtml(label) {
            return '<div class="sbp-image-placeholder sbp-builder-image-placeholder" role="img" aria-label="' + escapeHtml(label || 'Builder image') + '">'
                + '<span aria-hidden="true"></span><strong>Image Placeholder</strong><small>' + escapeHtml(label || 'Choose image') + '</small></div>';
        }

        function copyEditorAttrs(from, to) {
            ['data-sbp-element', 'data-sbp-node-id', 'data-sbp-node-type', 'data-sbp-node-name', 'data-sbp-editable', 'data-sbp-drop-target'].forEach((name) => {
                if (from.hasAttribute(name)) {
                    to.setAttribute(name, from.getAttribute(name) || '');
                }
            });
        }

        function ensureImageBlock(selected) {
            if (!selected.matches('img')) {
                selected.classList.add('sbp-image-block');
                return selected;
            }
            const block = document.createElement('div');
            block.className = 'sbp-image-block ' + (selected.className || 'sbp-el sbp-type-image');
            copyEditorAttrs(selected, block);
            const frame = document.createElement('figure');
            frame.className = 'sbp-image-frame';
            selected.className = 'sbp-image';
            ['data-sbp-element', 'data-sbp-node-id', 'data-sbp-node-type', 'data-sbp-node-name', 'data-sbp-editable', 'data-sbp-drop-target'].forEach((name) => {
                selected.removeAttribute(name);
            });
            frame.appendChild(selected.cloneNode(true));
            block.appendChild(frame);
            selected.replaceWith(block);
            return block;
        }

        function ensureImageFrame(selected) {
            const block = ensureImageBlock(selected);
            let frame = block.querySelector('.sbp-image-frame');
            if (!frame) {
                frame = document.createElement('figure');
                frame.className = 'sbp-image-frame';
                block.innerHTML = '';
                block.appendChild(frame);
            }
            return frame;
        }

        function replaceImageWithPlaceholder(selected, label) {
            const block = ensureImageBlock(selected);
            const frame = ensureImageFrame(block);
            frame.innerHTML = imagePlaceholderHtml(label);
            return block;
        }

        function applyImageContent(selected, content) {
            let block = ensureImageBlock(selected);
            const frame = ensureImageFrame(block);
            if (content.image_path && safePreviewMediaPath(content.image_path)) {
                let img = frame.querySelector('img.sbp-image');
                if (!img) {
                    frame.innerHTML = '';
                    img = document.createElement('img');
                    img.className = 'sbp-image';
                    img.setAttribute('loading', 'lazy');
                    frame.appendChild(img);
                }
                img.setAttribute('src', content.image_path);
                img.setAttribute('alt', content.alt_text || '');
                return block;
            }
            if (Object.prototype.hasOwnProperty.call(content, 'image_path')) {
                block = replaceImageWithPlaceholder(block, content.alt_text || 'Choose image');
            } else if (content.alt_text) {
                const img = frame.querySelector('img.sbp-image');
                if (img) {
                    img.setAttribute('alt', content.alt_text);
                }
                const placeholder = frame.querySelector('.sbp-builder-image-placeholder');
                const label = frame.querySelector('.sbp-builder-image-placeholder small');
                if (placeholder) {
                    placeholder.setAttribute('aria-label', content.alt_text);
                }
                if (label) {
                    label.textContent = content.alt_text;
                }
            }
            return block;
        }

        function patchNode(data) {
            const selected = document.querySelector('[data-sbp-node-id="' + escapeCssIdentifier(data.nodeId || '') + '"]');
            if (!selected) {
                return;
            }
            const content = (data.patch && data.patch.content) || data.content || {};
            const style = (data.patch && data.patch.style) || data.style || {};
            const advanced = (data.patch && data.patch.advanced) || data.advanced || {};
            applyStylePatch(selected, style);
            applyAdvancedPatch(selected, advanced);
            Object.keys(content).forEach((field) => {
                const fieldEl = selected.querySelector('[data-sbp-content-field="' + escapeCssIdentifier(field) + '"]');
                if (fieldEl && field !== 'image_path' && field !== 'alt_text') {
                    fieldEl.textContent = content[field] == null ? '' : String(content[field]);
                }
            });
            if (data.nodeType === 'image') {
                applyImageContent(selected, content);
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

        root.addEventListener('dragenter', handleCanvasDragOver, true);
        root.addEventListener('dragover', handleCanvasDragOver, true);
        root.addEventListener('drop', handleCanvasDrop, true);
        root.addEventListener('dragleave', (event) => {
            if (!(event.relatedTarget instanceof Node) || !root.contains(event.relatedTarget)) {
                clearCanvasDropIndicator();
            }
        }, true);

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
            if (data.type === 'sbp-drag-start') {
                activeCanvasDragWidget = String(data.widgetType || '');
                root.classList.toggle('is-canvas-dragging', activeCanvasDragWidget !== '');
            }
            if (data.type === 'sbp-drag-end') {
                activeCanvasDragWidget = '';
                root.classList.remove('is-canvas-dragging');
                clearCanvasDropIndicator();
            }
            if (data.type === 'sbp-apply-preview-patch' || data.type === 'sbp-node-live-patch') {
                patchNode(data);
            }
        });

        window.parent.postMessage({ type: 'sbp-preview-ready' }, safeOrigin);
    }
})();
