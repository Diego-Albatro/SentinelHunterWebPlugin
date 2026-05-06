# SentinelHunter Site Editor

CMS-7 upgrades media management with searchable grids, metadata editing, soft archive/unarchive, usage detection, and safe replacement uploads. See `docs/media_manager.md`.

CMS-1 adds a small raw PHP + MySQL website editor inside the existing SentinelHunter admin panel. It is not WordPress, Elementor, Laravel, React, or a drag-and-drop builder.

## What CMS-1 Edits

- Page records for home, product, pricing, pilot review, docs, contact, login, register, and dashboard.
- Section records for hero copy, major cards, buttons, and JSON-backed lists.
- Theme setting records for future theme editing and current dark red design metadata.
- Media assets uploaded under `public/uploads/`.

Public pages load database content when the CMS tables and seeded content are available. If the database is unavailable, tables are missing, or a section is not found, the site falls back to `app/site_content.php` and `app/theme.php`.

## Admin URLs

- `/admin/site-editor.php` lists editable pages and theme setting records.
- `/admin/site-editor-page.php?page=home` edits page metadata and section order/status.
- `/admin/site-editor-section.php?id=123` edits section fields and `content_json`.
- `/admin/media.php` lists uploaded image assets.
- `/admin/media_upload.php` uploads JPG, PNG, or WebP images.

All editor actions require admin login and CSRF.

## Install / Upgrade

For an existing local or hosted database:

1. Import `database/phase_cms1_schema.sql`.
2. Run `php scripts/cms1_seed_content.php`.
3. Run `php scripts/cms1_smoke_test.php`.

For fresh installs, `database/schema.sql` includes the CMS tables.

The seed script does not overwrite existing editor rows by default. Use `--update` only when you intentionally want to refresh seed-owned default content.

## Media Upload Rules

Allowed:

- `.jpg`
- `.jpeg`
- `.png`
- `.webp`

Blocked:

- PHP, PHTML, scripts, HTML, shell/batch files, executables, and SVG.

Uploads are stored as random filenames under:

- `/uploads/backgrounds/`
- `/uploads/pages/`
- `/uploads/icons/`
- `/uploads/misc/`

The database stores relative web paths only, such as `/uploads/backgrounds/example.webp`.

## Current Limits

- No drag-and-drop section ordering.
- No live visual preview.
- No full theme CSS generator.
- No WYSIWYG rich text editor.
- No media delete action in CMS-1.
- No payment, license API, or scanner behavior changes.

## CMS-2 Builder

CMS-2 adds `/admin/site-builder.php?page=home` for drag/drop ordering, add-from-template, duplicate, enable/disable, and preview actions. The section editor also includes structured block rows for common cards, stats, pricing cards, FAQs, timelines, and comparison tables.

See `docs/site_builder.md` for the builder workflow.
