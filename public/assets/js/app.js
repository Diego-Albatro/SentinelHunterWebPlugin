(() => {
    document.documentElement.classList.add('js-ready');

    const toggle = document.querySelector('.nav-toggle');
    const nav = document.querySelector('#primary-nav');

    if (toggle && nav) {
        const closeNav = () => {
            nav.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
        };

        toggle.addEventListener('click', () => {
            const isOpen = nav.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', String(isOpen));
        });

        nav.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', closeNav);
        });
    }

    document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
        anchor.addEventListener('click', (event) => {
            const target = document.querySelector(anchor.getAttribute('href'));
            if (!target) {
                return;
            }

            event.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    document.querySelectorAll('.button').forEach((button) => {
        button.addEventListener('pointerdown', () => button.classList.add('is-pressed'));
        button.addEventListener('pointerup', () => button.classList.remove('is-pressed'));
        button.addEventListener('pointerleave', () => button.classList.remove('is-pressed'));
    });

    document.querySelectorAll('[data-accordion] .faq-question').forEach((button) => {
        button.addEventListener('click', () => {
            const item = button.closest('.faq-item');
            if (!item) {
                return;
            }

            item.classList.toggle('is-open');
        });
    });

    document.querySelectorAll('[data-media-picker]').forEach((picker) => {
        picker.addEventListener('change', () => {
            const targetName = picker.getAttribute('data-media-picker');
            const input = document.querySelector(`[data-media-path-input="${targetName}"]`);
            if (input) {
                input.value = picker.value;
            }
            const preview = document.querySelector(`[data-media-picker-preview="${targetName}"]`);
            const image = preview ? preview.querySelector('img') : null;
            if (preview && image) {
                if (picker.value) {
                    const selected = picker.options[picker.selectedIndex];
                    image.setAttribute('src', selected ? selected.getAttribute('data-asset-url') || picker.value : picker.value);
                    preview.hidden = false;
                } else {
                    image.removeAttribute('src');
                    preview.hidden = true;
                }
            }
        });
    });

    document.querySelectorAll('[data-upload-preview-input]').forEach((input) => {
        input.addEventListener('change', () => {
            const form = input.closest('form');
            const preview = form ? form.querySelector('[data-upload-preview]') : null;
            const image = preview ? preview.querySelector('img') : null;
            const label = preview ? preview.querySelector('span') : null;
            const file = input.files && input.files[0] ? input.files[0] : null;
            if (!preview || !image || !label || !file) {
                return;
            }

            label.textContent = file.name;
            if (file.type && file.type.startsWith('image/')) {
                image.src = URL.createObjectURL(file);
                preview.hidden = false;
            } else {
                image.removeAttribute('src');
                preview.hidden = true;
            }
        });
    });

    const previewFrame = document.querySelector('[data-builder-preview-frame]');
    const previewLabel = document.querySelector('[data-builder-preview-label]');
    const previewOpenLink = document.querySelector('[data-builder-open-preview]');

    if (previewFrame) {
        const setPreviewUrl = (url, sourceButton = null) => {
            if (!url) {
                return;
            }

            previewFrame.setAttribute('src', url);
            if (previewLabel) {
                previewLabel.textContent = url;
            }

            document.querySelectorAll('[data-builder-preview-url]').forEach((button) => {
                button.classList.toggle('is-active-preview', button === sourceButton);
            });
        };

        document.querySelectorAll('[data-builder-preview-url]').forEach((button) => {
            button.addEventListener('click', () => {
                setPreviewUrl(button.getAttribute('data-builder-preview-url') || '', button);
            });
        });

        document.querySelectorAll('[data-builder-refresh-preview]').forEach((button) => {
            button.addEventListener('click', () => {
                const currentUrl = previewFrame.getAttribute('src');
                if (currentUrl) {
                    previewFrame.setAttribute('src', currentUrl);
                }
            });
        });

        if (previewOpenLink) {
            previewOpenLink.addEventListener('click', () => {
                previewOpenLink.setAttribute('href', previewOpenLink.getAttribute('href') || previewFrame.getAttribute('src') || '#');
            });
        }
    }

    document.querySelectorAll('[data-builder-page-select]').forEach((select) => {
        select.addEventListener('change', () => {
            const form = select.closest('form');
            if (form) {
                form.submit();
            }
        });
    });

    document.querySelectorAll('[data-theme-color-picker]').forEach((picker) => {
        const key = picker.getAttribute('data-theme-color-picker');
        const text = document.querySelector(`[data-theme-color-text="${key}"]`);
        if (!text) {
            return;
        }

        picker.addEventListener('input', () => {
            text.value = picker.value;
        });

        text.addEventListener('input', () => {
            if (/^#[0-9a-fA-F]{6}$/.test(text.value)) {
                picker.value = text.value;
            }
        });
    });

    document.querySelectorAll('[data-builder-repeater]').forEach((repeater) => {
        const updateNames = () => {
            const group = repeater.getAttribute('data-builder-repeater');
            repeater.querySelectorAll('[data-builder-row]').forEach((row, index) => {
                row.querySelectorAll('[data-field]').forEach((field) => {
                    const fieldName = field.getAttribute('data-field');
                    field.setAttribute('name', `${group}[${index}][${fieldName}]`);
                });
            });
        };

        updateNames();

        repeater.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }

            if (target.matches('[data-builder-add-row]')) {
                const firstRow = repeater.querySelector('[data-builder-row]');
                if (!firstRow) {
                    return;
                }

                const clone = firstRow.cloneNode(true);
                clone.querySelectorAll('input, textarea, select').forEach((field) => {
                    if (field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement) {
                        field.value = '';
                    } else if (field instanceof HTMLSelectElement) {
                        field.selectedIndex = 0;
                    }
                });
                repeater.appendChild(clone);
                updateNames();
            }

            if (target.matches('[data-builder-remove-row]')) {
                const rows = repeater.querySelectorAll('[data-builder-row]');
                const row = target.closest('[data-builder-row]');
                if (row && rows.length > 1) {
                    row.remove();
                    updateNames();
                }
            }

            if (target.matches('[data-builder-move-row]')) {
                const row = target.closest('[data-builder-row]');
                if (!row) {
                    return;
                }

                const direction = target.getAttribute('data-builder-move-row');
                if (direction === 'up' && row.previousElementSibling && row.previousElementSibling.matches('[data-builder-row]')) {
                    repeater.insertBefore(row, row.previousElementSibling);
                }

                if (direction === 'down' && row.nextElementSibling && row.nextElementSibling.matches('[data-builder-row]')) {
                    repeater.insertBefore(row.nextElementSibling, row);
                }

                updateNames();
            }
        });

        repeater.addEventListener('input', updateNames);
    });

    document.querySelectorAll('[data-copy-code]').forEach((button) => {
        button.addEventListener('click', async () => {
            const card = button.closest('.code-card');
            const code = card ? card.querySelector('code') : null;
            if (!code || !navigator.clipboard) {
                return;
            }

            try {
                await navigator.clipboard.writeText(code.textContent || '');
                const original = button.textContent;
                button.textContent = 'Copied';
                window.setTimeout(() => {
                    button.textContent = original;
                }, 1400);
            } catch (_) {
                button.textContent = 'Copy failed';
            }
        });
    });

    document.querySelectorAll('[data-copy-text]').forEach((button) => {
        button.addEventListener('click', async () => {
            const text = button.getAttribute('data-copy-text') || '';
            if (!text || !navigator.clipboard) {
                return;
            }

            const original = button.textContent;
            try {
                await navigator.clipboard.writeText(text);
                button.textContent = 'Copied';
            } catch (_) {
                button.textContent = 'Copy failed';
            }
            window.setTimeout(() => {
                button.textContent = original;
            }, 1400);
        });
    });

    document.querySelectorAll('[data-builder-list]').forEach((list) => {
        let dragging = null;

        const updateButtons = () => {
            const items = Array.from(list.querySelectorAll('[data-builder-item]'));
            items.forEach((item, index) => {
                const up = item.querySelector('[data-builder-move="up"]');
                const down = item.querySelector('[data-builder-move="down"]');
                if (up) {
                    up.disabled = index === 0;
                }
                if (down) {
                    down.disabled = index === items.length - 1;
                }
            });
        };

        list.addEventListener('dragstart', (event) => {
            dragging = event.target.closest('[data-builder-item]');
            if (dragging) {
                dragging.classList.add('is-dragging');
                event.dataTransfer.effectAllowed = 'move';
            }
        });

        list.addEventListener('dragend', () => {
            if (dragging) {
                dragging.classList.remove('is-dragging');
                dragging = null;
            }
            updateButtons();
        });

        list.addEventListener('dragover', (event) => {
            if (!dragging) {
                return;
            }
            event.preventDefault();
            const afterElement = Array.from(list.querySelectorAll('[data-builder-item]:not(.is-dragging)')).find((item) => {
                const box = item.getBoundingClientRect();
                return event.clientY < box.top + box.height / 2;
            });
            if (afterElement) {
                list.insertBefore(dragging, afterElement);
            } else {
                list.appendChild(dragging);
            }
        });

        list.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }

            const move = target.getAttribute('data-builder-move');
            if (!move) {
                return;
            }

            const item = target.closest('[data-builder-item]');
            if (!item) {
                return;
            }

            if (move === 'up' && item.previousElementSibling) {
                list.insertBefore(item, item.previousElementSibling);
            }

            if (move === 'down' && item.nextElementSibling) {
                list.insertBefore(item.nextElementSibling, item);
            }

            updateButtons();
        });

        updateButtons();
    });
})();
