# Builder Pro CMS Import Bridge

Builder-Pro-3G adds a one-way import bridge from the existing CMS tables into Builder Pro JSON.

The public website remains unchanged. Builder Pro still renders from `builder_pages`, but those rows can now be generated from the real CMS content in `site_pages` and `site_sections` instead of unrelated starter content.

## Source Tables

The importer reads:

- `site_pages`
- `site_sections`
- `site_theme_settings`
- `builder_pages`

It does not read secrets, license data, scanner files, or `.env`.

## Supported Slugs

The importer supports the same known page slugs as the CMS:

- `home`
- `product`
- `pricing`
- `pilot_review`
- `docs`
- `contact`
- `login`
- `register`
- `dashboard`

## Commands

Dry-run report only:

```powershell
F:\php82_cli\php.exe scripts\builder_pro_import_cms_pages.php --dry-run
```

Import all supported CMS pages into `builder_pages`:

```powershell
F:\php82_cli\php.exe scripts\builder_pro_import_cms_pages.php --update
```

Import one slug:

```powershell
F:\php82_cli\php.exe scripts\builder_pro_import_cms_pages.php --update --slug=home
```

Without `--update`, existing Builder Pro rows are preserved by default.

## Mapping

Every imported page is wrapped in:

```text
page
  global_header
  page_content
  global_footer
```

CMS sections are converted into Builder Pro sections. Known section types are mapped into structured Builder Pro elements:

- `hero` and `hero_split` become heading/text/button/image sections.
- `feature_grid`, `cards`, docs blocks, trust badges, metrics, and timelines become component `repeater` elements.
- `pricing_cards` and `pricing_matrix` become pricing component repeaters.
- `faq` and `faq_accordion` become FAQ component repeaters.
- `testimonial_cards` become `testimonial` elements.
- `code_snippet_panel` becomes escaped `code_snippet` output.
- `media_panel`, dashboard, and unsupported visual sections get safe visual placeholders.

Unsupported section types become generic safe sections and keep source metadata in `settings.advanced`. Structured source JSON is preserved in Builder Pro metadata but is not printed directly into the preview.

## Source Labels

Imported JSON includes:

```json
"globals": {
  "source": {
    "type": "cms_import",
    "label": "Imported CMS page"
  }
}
```

The Builder Pro admin shell uses this metadata to show a source-aware status instead of implying seeded Builder Pro content is the live public website.

## Safety

The importer is CLI-only. It validates generated Builder Pro JSON before saving, keeps renderer escaping in place, and never mutates public CMS tables. Public pages continue to render from existing PHP/CMS code until a later integration phase.
