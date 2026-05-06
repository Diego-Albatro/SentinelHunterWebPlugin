# SentinelHunter Advanced Block Library

CMS-6 adds reusable section templates for the raw PHP Site Builder. Blocks are stored in `site_sections.content_json`, edited through structured admin controls, and rendered only through known safe helper functions.

## Blocks

- `hero_split`: hero copy, trust badges, mini stats, image/background paths, and CTA buttons.
- `security_feature_grid`: feature cards with icons, severity/tag labels, body text, and links.
- `pricing_matrix`: pricing cards with feature lists, highlighted cards, badges, and CTA buttons.
- `faq_accordion`: FAQ rows with question, answer, and category.
- `comparison_table`: columns, rows, and an optional highlighted/recommended column.
- `process_timeline`: timeline steps with step label, title, body, icon, duration, and status.
- `testimonial_cards`: quote cards with name, role/company, rating, and optional image path.
- `metrics_dashboard`: dashboard panels with metric value, label, trend, and description.
- `docs_resource_grid`: documentation resource cards with category and link controls.
- `contact_cta_panel`: contact/support cards plus a safe support note.
- `trust_badge_row`: compact assurance badges.
- `code_snippet_panel`: escaped code text with an optional copy button.

## Editing

Open `/admin/site-builder.php?page=home` and choose an advanced template from the grouped template picker. Advanced templates are grouped by purpose:

- Hero
- Marketing
- Pricing
- Trust
- Docs
- Contact
- Utility

After adding a block, open the section editor. Common fields are edited with structured controls and repeated rows can be added, moved, or removed with vanilla JavaScript. The advanced JSON textarea remains available for complex edits, but invalid JSON is rejected.

## Public Rendering

Public pages still use their existing PHP layouts and fall back to `app/site_content.php` if database content is missing or invalid. CMS-6 adds safe rendering helpers for advanced blocks and lets public pages render additional enabled CMS sections that are not already part of the hard-coded layout.

Rendering rules:

- only known block types are rendered
- all text is escaped
- public links are validated
- code snippets are displayed as escaped text
- preview markers from CMS-3 still apply
- theme variables from CMS-4 still apply
- CMS-5 revision snapshots still occur before supported edits
- CMS-7 media picker and usage detection can help find image paths used by block JSON

## Security Notes

- Admin login is required for builder/editor access.
- CSRF remains required for every state-changing action.
- URLs must be relative, anchors, `mailto:`, `tel:`, or HTTP(S).
- Code snippets are never executed.
- No raw secrets, license keys, hardware IDs, or device fingerprints are stored in block content.
- No frontend framework, CDN dependency, Node build step, or payment logic is added.

## Current Limits

CMS-6 is not a full frontend canvas editor. It does not include visual diffing, full undo/redo, animation controls, custom CSS editing, or media delete/replace workflows.
