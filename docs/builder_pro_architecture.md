# SentinelBuilder Pro Architecture

Builder-Pro-1 starts a new builder architecture for SentinelHunter. It does not reuse the CMS-9 visual builder as the foundation. CMS-1 through CMS-8 remain stable and unchanged.

Builder-Pro-1 only adds the data model, PHP schema helpers, validators, sample JSON, optional migration, and smoke tests. Builder-Pro-2 adds the standalone PHP renderer. Neither phase builds a new UI, drag/drop editor, or public-page replacement.

## Goals

- Represent pages as nested JSON trees.
- Support sections, containers, grids, columns, and widgets.
- Keep layout, content, style, advanced, and responsive settings separated.
- Allow future PHP rendering without executing JSON as code.
- Support global header and footer references.
- Validate dynamic tags through an allowlist.
- Reject unsafe URLs, script tags, PHP code, event handlers, and unknown element/style types.

## Files

- `app/builder_pro_schema.php` defines allowed element types, style properties, breakpoints, dynamic tags, default elements, and a sample page structure.
- `app/builder_pro_validator.php` validates Builder Pro page JSON and recursively checks elements/settings.
- `examples/builder_pro_sample_page.json` provides a nested sample page.
- `database/phase_builder_pro1_schema.sql` provides an optional future `builder_pages` table.
- `scripts/builder_pro1_smoke_test.php` verifies schema and validator behavior.
- `app/builder_pro_renderer.php` renders validated Builder Pro JSON into safe HTML/CSS.
- `app/builder_pro_dynamic_tags.php` resolves allowlisted dynamic tags without executing code.

## Page Storage

Builder-Pro-1 does not apply a migration automatically. The optional future table is:

```sql
builder_pages(page_slug, builder_json, status, created_at, updated_at)
```

The table is separate from existing CMS tables so CMS-1 through CMS-8 can continue working. Future phases may map existing CMS page slugs to Builder Pro JSON when the renderer is ready.

## Renderer Compatibility

The JSON tree is designed so a future PHP renderer can walk:

```text
page -> section -> container/grid -> column -> widget
```

Each element has:

- `content` for text, images, URLs, repeaters, and dynamic tags
- `style` for allowlisted visual properties
- `advanced` for margin, padding, classes, visibility, z-index, and anchors
- `responsive` for desktop/tablet/mobile overrides

The renderer escapes output, resolves only approved dynamic tags, and ignores unsupported settings safely. Public pages should not switch to Builder Pro rendering until the Builder-Pro-3 admin shell and draft/publish lifecycle are designed.

## Security Boundary

Builder Pro JSON is data only. It must never contain executable PHP, arbitrary JavaScript, arbitrary CSS, or raw secrets. Validators reject dangerous patterns before data is accepted.

The new architecture does not modify:

- license API behavior
- scanner/client files
- `.env`
- payment logic
- live/cPanel deployment files
- CMS-9 experimental UI files
