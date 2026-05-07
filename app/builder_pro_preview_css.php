<?php
declare(strict_types=1);

function builder_pro_preview_css(array $context = []): string
{
    return <<<'CSS'
.sbp-rendered-page {
    --sbp-site-bg: #050505;
    --sbp-site-panel: #101010;
    --sbp-site-panel-2: #151515;
    --sbp-site-line: rgba(255, 255, 255, 0.12);
    --sbp-site-line-strong: rgba(255, 37, 37, 0.38);
    --sbp-site-text: #ffffff;
    --sbp-site-muted: #d7d7d7;
    --sbp-site-soft: #aaaab5;
    --sbp-site-red: #ff2525;
    --sbp-site-red-soft: #ff6b6b;
    --sbp-site-glow: 0 0 40px rgba(255, 37, 37, 0.22);
    min-height: 100vh;
    background:
        radial-gradient(circle at 18% 8%, rgba(255, 37, 37, 0.12), transparent 28%),
        linear-gradient(180deg, #060606 0%, #050505 52%, #090909 100%);
    color: var(--sbp-site-text);
    font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif;
    line-height: 1.55;
}

.sbp-rendered-page *,
.sbp-rendered-page *::before,
.sbp-rendered-page *::after {
    box-sizing: border-box;
}

.sbp-rendered-page .sbp-type-page {
    min-height: 100vh;
    background: transparent;
}

.sbp-rendered-page .container,
.sbp-rendered-page .sbp-cms-section-inner,
.sbp-rendered-page .sbp-site-header,
.sbp-rendered-page .sbp-site-footer {
    width: min(1180px, calc(100% - 40px));
    margin-left: auto;
    margin-right: auto;
}

.sbp-rendered-page .sbp-type-global_header,
.sbp-rendered-page .sbp-site-header-frame {
    position: sticky;
    top: 0;
    z-index: 5;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    background: rgba(7, 7, 7, 0.96);
    backdrop-filter: blur(14px);
}

.sbp-rendered-page .sbp-type-header,
.sbp-rendered-page .sbp-site-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    min-height: 76px;
}

.sbp-rendered-page .sbp-primary-nav,
.sbp-rendered-page .sbp-type-nav {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 18px;
    flex-wrap: wrap;
}

.sbp-rendered-page .sbp-type-logo {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    min-width: max-content;
    color: inherit;
    text-decoration: none;
    font-weight: 900;
}

.sbp-rendered-page .sbp-logo-copy {
    display: grid;
    gap: 2px;
}

.sbp-rendered-page .sbp-logo-copy strong {
    font-size: 19px;
    line-height: 1.05;
}

.sbp-rendered-page .sbp-logo-copy small {
    color: var(--sbp-site-soft);
    font-size: 11px;
    font-weight: 700;
}

.sbp-rendered-page .sbp-type-nav_item,
.sbp-rendered-page .sbp-type-social_link {
    color: #f5f5f5;
    text-decoration: none;
    font-size: 14px;
    font-weight: 800;
}

.sbp-rendered-page .sbp-type-nav_item:hover,
.sbp-rendered-page .sbp-type-social_link:hover {
    color: var(--sbp-site-red-soft);
}

.sbp-rendered-page .sbp-type-button,
.sbp-rendered-page .sbp-component-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: fit-content;
    min-height: 44px;
    padding: 12px 18px;
    border: 1px solid rgba(255, 37, 37, 0.35);
    border-radius: 10px;
    background: linear-gradient(180deg, #ff3434, #d71919);
    color: #ffffff;
    text-decoration: none;
    font-weight: 900;
    box-shadow: var(--sbp-site-glow);
}

.sbp-rendered-page .sbp-type-page_content,
.sbp-rendered-page .sbp-page-content {
    display: block;
}

.sbp-rendered-page .sbp-type-section,
.sbp-rendered-page .sbp-page-section {
    position: relative;
    padding: 76px 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.sbp-rendered-page .sbp-type-heading {
    max-width: 920px;
    margin: 0;
    letter-spacing: 0;
}

.sbp-rendered-page h1.sbp-type-heading {
    font-size: clamp(42px, 7vw, 72px);
    line-height: 0.98;
}

.sbp-rendered-page h2.sbp-type-heading {
    font-size: clamp(30px, 4vw, 46px);
    line-height: 1.08;
}

.sbp-rendered-page h3.sbp-type-heading,
.sbp-rendered-page .sbp-component h3 {
    font-size: 21px;
    line-height: 1.2;
}

.sbp-rendered-page .sbp-type-text {
    max-width: 760px;
    margin: 0;
    color: var(--sbp-site-muted);
}

.sbp-rendered-page img.sbp-el {
    display: block;
    max-width: 100%;
    height: auto;
    border: 1px solid rgba(255, 255, 255, 0.1);
    box-shadow: 0 24px 70px rgba(0, 0, 0, 0.34);
}

.sbp-rendered-page figure.sbp-type-image {
    width: min(100%, 720px);
    margin: 0;
}

.sbp-rendered-page .sbp-builder-image-placeholder {
    min-height: 260px;
    display: grid;
    place-items: center;
    gap: 8px;
    padding: 24px;
    border: 1px dashed rgba(255, 37, 37, 0.42);
    border-radius: 18px;
    background:
        linear-gradient(135deg, rgba(255, 37, 37, 0.12), transparent 46%),
        rgba(255, 255, 255, 0.04);
    color: var(--sbp-site-muted);
    text-align: center;
}

.sbp-rendered-page .sbp-builder-image-placeholder span {
    width: 54px;
    height: 42px;
    display: block;
    border: 2px solid rgba(255, 255, 255, 0.36);
    border-radius: 12px;
    background: linear-gradient(145deg, rgba(255, 255, 255, 0.12), rgba(255, 37, 37, 0.12));
}

.sbp-rendered-page .sbp-builder-image-placeholder strong,
.sbp-rendered-page .sbp-empty-placeholder strong {
    color: #ffffff;
    font-weight: 900;
}

.sbp-rendered-page .sbp-builder-image-placeholder small,
.sbp-rendered-page .sbp-empty-placeholder span {
    color: var(--sbp-site-soft);
    font-size: 13px;
    font-weight: 800;
}

.sbp-rendered-page .sbp-empty-placeholder {
    min-height: 96px;
    display: grid;
    place-items: center;
    gap: 6px;
    padding: 18px;
    border: 1px dashed rgba(255, 255, 255, 0.18);
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.035);
    text-align: center;
}

.sbp-rendered-page .sbp-card,
.sbp-rendered-page .sbp-component-card,
.sbp-rendered-page .sbp-price-card,
.sbp-rendered-page .sbp-metric-card,
.sbp-rendered-page .sbp-doc-card {
    border: 1px solid var(--sbp-site-line);
    border-radius: 18px;
    background:
        linear-gradient(180deg, rgba(255, 255, 255, 0.055), rgba(255, 255, 255, 0.025)),
        var(--sbp-site-panel);
    box-shadow: 0 24px 70px rgba(0, 0, 0, 0.26);
}

.sbp-rendered-page .sbp-component {
    width: 100%;
}

.sbp-rendered-page .sbp-component-grid,
.sbp-rendered-page .sbp-pricing-grid,
.sbp-rendered-page .sbp-metrics-grid,
.sbp-rendered-page .sbp-docs-grid,
.sbp-rendered-page .sbp-contact-panel {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}

.sbp-rendered-page .sbp-component-card,
.sbp-rendered-page .sbp-price-card,
.sbp-rendered-page .sbp-metric-card,
.sbp-rendered-page .sbp-doc-card {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 22px;
}

.sbp-rendered-page .sbp-component-card h3,
.sbp-rendered-page .sbp-price-card h3,
.sbp-rendered-page .sbp-doc-card h3 {
    margin: 0;
}

.sbp-rendered-page .sbp-component-card p,
.sbp-rendered-page .sbp-price-card p,
.sbp-rendered-page .sbp-doc-card p,
.sbp-rendered-page .sbp-metric-card p {
    margin: 0;
    color: var(--sbp-site-muted);
}

.sbp-rendered-page .sbp-component-kicker {
    width: fit-content;
    color: var(--sbp-site-red-soft);
    font-size: 12px;
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: 0.08em;
}

.sbp-rendered-page .sbp-component-icon {
    width: 36px;
    height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    background: rgba(255, 37, 37, 0.12);
    color: var(--sbp-site-red-soft);
    font-weight: 900;
}

.sbp-rendered-page .sbp-price-card.is-highlighted {
    border-color: var(--sbp-site-line-strong);
    box-shadow: 0 0 0 1px rgba(255, 37, 37, 0.18), var(--sbp-site-glow);
}

.sbp-rendered-page .sbp-price-card strong,
.sbp-rendered-page .sbp-metric-card strong {
    color: #ffffff;
    font-size: 30px;
    line-height: 1.05;
}

.sbp-rendered-page .sbp-price-card ul {
    display: grid;
    gap: 8px;
    margin: 0;
    padding-left: 18px;
    color: var(--sbp-site-muted);
}

.sbp-rendered-page .sbp-faq-list {
    display: grid;
    gap: 12px;
}

.sbp-rendered-page .sbp-faq-item,
.sbp-rendered-page details {
    padding: 18px;
    border: 1px solid var(--sbp-site-line);
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.055);
}

.sbp-rendered-page summary {
    cursor: pointer;
    font-weight: 900;
}

.sbp-rendered-page .sbp-timeline {
    display: grid;
    gap: 16px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.sbp-rendered-page .sbp-timeline li {
    position: relative;
    padding: 22px 22px 22px 62px;
    border: 1px solid var(--sbp-site-line);
    border-radius: 18px;
    background: rgba(255, 255, 255, 0.045);
}

.sbp-rendered-page .sbp-timeline-step {
    position: absolute;
    left: 20px;
    top: 22px;
    width: 26px;
    height: 26px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: var(--sbp-site-red);
    color: #fff;
    font-size: 11px;
    font-weight: 900;
}

.sbp-rendered-page .sbp-trust-row {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.sbp-rendered-page .sbp-trust-badge {
    display: inline-grid;
    gap: 4px;
    padding: 12px 14px;
    border: 1px solid var(--sbp-site-line);
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.055);
}

.sbp-rendered-page .sbp-code-panel {
    margin: 0;
    overflow: hidden;
    border: 1px solid var(--sbp-site-line);
    border-radius: 18px;
    background: #0c0c0e;
}

.sbp-rendered-page .sbp-code-panel figcaption {
    padding: 12px 16px;
    border-bottom: 1px solid var(--sbp-site-line);
    color: var(--sbp-site-red-soft);
    font-weight: 900;
}

.sbp-rendered-page .sbp-code-panel pre {
    margin: 0;
    padding: 18px;
    overflow: auto;
    color: #f5f5f5;
}

.sbp-rendered-page .sbp-visual-placeholder {
    position: relative;
    min-height: 138px;
    display: grid;
    place-items: center;
    gap: 6px;
    padding: 18px;
    overflow: hidden;
    border: 1px solid var(--sbp-site-line-strong);
    border-radius: 16px;
    background:
        radial-gradient(circle at 50% 50%, rgba(255, 37, 37, 0.2), transparent 31%),
        linear-gradient(145deg, rgba(255, 255, 255, 0.08), rgba(255, 255, 255, 0.02));
    box-shadow: var(--sbp-site-glow);
}

.sbp-rendered-page .sbp-radar-ring,
.sbp-rendered-page .sbp-radar-sweep {
    position: absolute;
    left: 50%;
    top: 50%;
    border-radius: 50%;
    transform: translate(-50%, -50%);
    pointer-events: none;
}

.sbp-rendered-page .sbp-radar-ring-one {
    width: 108px;
    height: 108px;
    border: 1px solid rgba(255, 37, 37, 0.45);
}

.sbp-rendered-page .sbp-radar-ring-two {
    width: 162px;
    height: 162px;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.sbp-rendered-page .sbp-radar-sweep {
    width: 1px;
    height: 82px;
    background: linear-gradient(180deg, rgba(255, 37, 37, 0.9), transparent);
    transform-origin: bottom center;
    transform: translate(-50%, -100%) rotate(42deg);
}

.sbp-rendered-page .sbp-visual-placeholder strong,
.sbp-rendered-page .sbp-visual-placeholder small {
    position: relative;
    z-index: 1;
}

.sbp-rendered-page .sbp-visual-placeholder small {
    color: var(--sbp-site-soft);
    font-weight: 800;
}

.sbp-rendered-page .sbp-type-section.sbp-selected,
.sbp-rendered-page .sbp-type-container.sbp-selected,
.sbp-rendered-page .sbp-type-column.sbp-selected,
.sbp-rendered-page .sbp-type-page_content.sbp-selected {
    position: relative;
}

.sbp-rendered-page .sbp-type-section.sbp-selected::after,
.sbp-rendered-page .sbp-type-container.sbp-selected::after,
.sbp-rendered-page .sbp-type-column.sbp-selected::after,
.sbp-rendered-page .sbp-type-page_content.sbp-selected::after {
    content: "Canvas drop target";
    position: absolute;
    right: 12px;
    bottom: 12px;
    z-index: 6;
    padding: 7px 10px;
    border: 1px solid rgba(255, 37, 37, 0.28);
    border-radius: 999px;
    background: rgba(5, 5, 5, 0.82);
    color: #fff;
    font-size: 11px;
    font-weight: 800;
    pointer-events: none;
}

.sbp-rendered-page .sbp-type-footer,
.sbp-rendered-page .sbp-site-footer {
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.sbp-editor-preview .sbp-el {
    outline: 1px solid transparent;
    outline-offset: 2px;
    cursor: pointer;
    transition: outline-color 0.15s ease, box-shadow 0.15s ease;
}

.sbp-editor-preview [data-sbp-inline-editable="1"] {
    cursor: text;
    border-radius: 4px;
    transition: background-color 0.15s ease, box-shadow 0.15s ease;
}

.sbp-editor-preview [data-sbp-inline-editable="1"]:hover,
.sbp-editor-preview [data-sbp-inline-editable="1"].sbp-inline-editing,
.sbp-editor-preview [data-sbp-inline-editable="1"][contenteditable="true"]:focus {
    background: rgba(255, 37, 37, 0.1);
    box-shadow: 0 0 0 2px rgba(255, 37, 37, 0.2);
    outline: none;
}

.sbp-editor-preview [data-sbp-inline-editable="1"][contenteditable="true"] {
    caret-color: var(--sbp-site-red);
    -webkit-user-modify: read-write-plaintext-only;
}

.sbp-editor-preview .sbp-hoverable:hover,
.sbp-editor-preview .sbp-el:hover {
    outline-color: rgba(255, 37, 37, 0.34);
    box-shadow: 0 0 0 1px rgba(255, 37, 37, 0.08);
}

.sbp-editor-preview .sbp-selected {
    outline: 2px solid var(--sbp-site-red);
    outline-offset: 4px;
}

.sbp-editor-preview .sbp-type-global_header::before,
.sbp-editor-preview .sbp-type-page_content::before,
.sbp-editor-preview .sbp-type-global_footer::before,
.sbp-editor-preview .sbp-type-section::before {
    position: absolute;
    left: 12px;
    top: 10px;
    z-index: 3;
    padding: 4px 8px;
    border-radius: 999px;
    background: rgba(255, 37, 37, 0.9);
    color: #fff;
    font-size: 11px;
    font-weight: 900;
    opacity: 0;
    transform: translateY(-3px);
    transition: opacity 0.15s ease, transform 0.15s ease;
    pointer-events: none;
}

.sbp-editor-preview .sbp-type-global_header,
.sbp-editor-preview .sbp-type-page_content,
.sbp-editor-preview .sbp-type-global_footer {
    position: relative;
}

.sbp-editor-preview .sbp-type-global_header::before {
    content: "Global Header";
}

.sbp-editor-preview .sbp-type-page_content::before {
    content: "Page Content";
}

.sbp-editor-preview .sbp-type-global_footer::before {
    content: "Global Footer";
}

.sbp-editor-preview .sbp-type-section::before {
    content: "Section";
}

.sbp-editor-preview .sbp-type-global_header:hover::before,
.sbp-editor-preview .sbp-type-page_content:hover::before,
.sbp-editor-preview .sbp-type-global_footer:hover::before,
.sbp-editor-preview .sbp-type-section:hover::before,
.sbp-editor-preview .sbp-selected::before {
    opacity: 1;
    transform: translateY(0);
}

.sbp-device-frame {
    width: 100%;
    max-width: 1440px;
}

.sbp-admin-shell[data-device="tablet"] .sbp-device-frame {
    width: 768px;
}

.sbp-admin-shell[data-device="mobile"] .sbp-device-frame {
    width: 390px;
}

@media (max-width: 900px) {
    .sbp-rendered-page .sbp-type-header,
    .sbp-rendered-page .sbp-site-header {
        flex-direction: column;
        align-items: stretch;
    }

    .sbp-rendered-page .sbp-primary-nav,
    .sbp-rendered-page .sbp-type-nav {
        justify-content: flex-start;
    }

    .sbp-rendered-page .sbp-component-grid,
    .sbp-rendered-page .sbp-pricing-grid,
    .sbp-rendered-page .sbp-metrics-grid,
    .sbp-rendered-page .sbp-docs-grid,
    .sbp-rendered-page .sbp-contact-panel {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 680px) {
    .sbp-rendered-page .container,
    .sbp-rendered-page .sbp-cms-section-inner,
    .sbp-rendered-page .sbp-site-header,
    .sbp-rendered-page .sbp-site-footer {
        width: min(100% - 24px, 1180px);
    }

    .sbp-rendered-page .sbp-type-section,
    .sbp-rendered-page .sbp-page-section {
        padding: 54px 0;
    }
}
CSS;
}
