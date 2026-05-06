# SentinelHunter Site Builder

CMS-2 adds a visual section/block builder foundation on top of the CMS-1 tables. It remains raw PHP, MySQL, HTML, CSS, and vanilla JavaScript for cPanel/shared hosting.

## Builder URL

Open:

```text
/admin/site-builder.php?page=home
```

Use another page slug for other public pages:

```text
/admin/site-builder.php?page=pricing
/admin/site-builder.php?page=pilot_review
/admin/site-builder.php?page=docs
```

The builder requires admin login.

## What the Builder Does

- Lists sections for one page.
- Shows a live preview pane for the selected public page.
- Highlights selected sections in preview mode where section records are available.
- Supports drag/drop section ordering.
- Provides up/down buttons as a non-drag fallback.
- Saves order with a CSRF-protected POST.
- Adds sections from predefined templates.
- Duplicates sections.
- Disables/enables sections instead of hard deleting them.
- Opens the structured section editor.
- Opens the public page preview in a new tab.

## Section Templates

CMS-2 includes:

- hero
- feature_grid
- stats_strip
- pricing_cards
- faq
- docs_blocks
- contact_cards
- cta_banner
- timeline
- comparison_table
- dashboard_mockup
- media_panel
- text_panel

Templates create `site_sections` records and store block data in `site_sections.content_json`.

## Structured Section Editing

The section editor now provides structured rows for common block types:

- cards and feature grids
- stats
- pricing cards
- FAQ items
- timeline steps
- comparison table rows
- dashboard mockup panels

The advanced JSON textarea remains available for complex sections. Invalid JSON is rejected.

## Media Picker

The section editor can select uploaded media from `media_assets` for:

- `image_path`
- `background_image`

Uploads still happen only through `/admin/media_upload.php`.

## Public Rendering

Public pages continue to fall back to `app/site_content.php` if CMS content is missing or invalid. Incremental rendering support is included for:

- feature cards
- stats strip
- pricing cards
- FAQ items
- docs blocks
- timeline items

CMS-3 adds read-only preview markers for major editable sections. See `docs/site_preview.md` for the iframe preview route, selected section highlighting, and admin-only edit overlay rules.

CMS-4 adds global brand and style controls. See `docs/theme_builder.md` for editable theme settings, validation rules, and safe CSS variable rendering.

CMS-5 adds revision history and restore support. See `docs/revision_history.md` for snapshot timing, restore rules, and limitations.

CMS-6 adds an advanced block library with richer marketing, pricing, FAQ, comparison, timeline, testimonial, dashboard, docs, contact, trust badge, and escaped code-snippet blocks. See `docs/block_library.md` for templates, structured editing rules, public rendering behavior, and safety constraints.

## Limits

CMS-2/CMS-3 is not a full Elementor clone. It does not include:

- live frontend canvas editing
- WYSIWYG rich text
- revision history
- undo/redo
- advanced theme CSS generation
- frontend drag-and-drop editing
