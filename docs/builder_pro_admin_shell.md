# SentinelBuilder Pro Admin Shell

Builder-Pro-3 adds the first isolated admin builder shell for SentinelBuilder Pro. It does not replace public pages and it does not use the experimental CMS-9 visual builder.

## Routes

- `/admin/builder-pro.php?page=home` opens the standalone builder shell.
- `/admin/builder-pro-api.php` handles POST-only JSON operations.
- `/admin/builder-pro-preview.php?page=home` renders an admin-only preview page.

All routes require an authenticated admin session.

## Builder Shell

The shell has a dark top bar, a left editor sidebar, and a right preview canvas.

Sidebar tabs:

- Elements: widget palette cards for the future insert/drag workflow.
- Content: common content fields for the selected node.
- Style: safe allowlisted style controls.
- Advanced: anchor, classes, z-index, spacing, and responsive summary.
- Navigator: recursive tree view for page, sections, containers, columns, and widgets.
- JSON: advanced JSON editor, validation, and sample reset.

The right preview renders the current Builder Pro JSON through `app/builder_pro_renderer.php`. The preview is isolated from public pages and does not write to the database.

## API Flow

`builder-pro-api.php` supports:

- `load_page`
- `save_page`
- `save_node`
- `validate_json`
- `render_preview`
- `reset_sample`

Mutations require CSRF. All responses are JSON. Invalid JSON, unsafe URLs, script tags, PHP tags, and unapproved schema fields are rejected by the Builder-Pro-1 validator before render or save. `save_node` loads the current page JSON, patches one selected element by id, validates the full page, then saves only if validation passes.

## Storage

`app/builder_pro_storage.php` uses the optional `builder_pages` table from `database/phase_builder_pro1_schema.sql` when present. If the table is missing, the builder runs in sample mode using `examples/builder_pro_sample_page.json`.

Builder-Pro-3 never imports migrations automatically and never changes public page rendering.

Builder-Pro-3P3 adds per-page storage helpers and `scripts/builder_pro_seed_pages.php`. After the optional table exists, run the seed script to create one Builder Pro JSON row for each known public slug. Missing rows now show a clear `Missing Page Record` state instead of silently rendering the same Home sample for every page.

## Next Phase

Builder-Pro-4 can add the real drag/drop engine on top of this shell. The current phase intentionally keeps the editor simple and schema-driven.
