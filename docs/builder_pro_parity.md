# Builder-Pro-3H Frontend Parity Notes

Builder-Pro-3H improves preview parity without replacing public page rendering. Public PHP pages and global `style.css` / `app.js` remain unchanged.

## Preview CSS

Builder Pro now renders scoped preview CSS through `app/builder_pro_preview_css.php`.

- The CSS is scoped under `.sbp-rendered-page`.
- Editor-only affordances are scoped under `.sbp-editor-preview`.
- Header, nav, CTA, page sections, cards, pricing, FAQ, timeline, metrics, docs, trust badges, contact panels, code snippets, and placeholder visuals have Builder Pro preview styling.
- The CSS is returned through the existing Builder Pro preview CSS route, so it stays CSP-compatible and does not rely on inline style blocks.

## Component Rendering

`app/builder_pro_components.php` contains safe component renderers for CMS-derived structured data:

- feature/signal cards
- pricing cards
- FAQ details/list output
- process timeline
- metrics/dashboard cards
- docs resource grid
- trust badges
- contact CTA cards
- escaped code snippets
- radar/dashboard/media placeholders

Arrays and objects are never printed directly as visible JSON. Known structures render as components; unsupported structures render a safe placeholder while their source metadata remains in the Builder Pro JSON.

## Import Parity

The CMS importer maps `site_sections.content_json` into Builder Pro `repeater` component elements where practical. Existing CMS source metadata remains in `settings.advanced`, including:

- `source_section_type`
- `source_section_key`
- `source_page_slug`
- `source_section_id`

Run this after CMS content changes when Builder Pro parity needs to be refreshed:

```powershell
F:\php82_cli\php.exe scripts\builder_pro_import_cms_pages.php --update
```

## Security

Renderer safety remains the same:

- no arbitrary PHP execution
- no arbitrary JavaScript execution
- no raw script tags
- no `javascript:` URLs
- code snippets are escaped
- URLs are validated before output
- public pages are not modified
