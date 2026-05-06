# SentinelBuilder Pro JSON Schema

Builder Pro pages are JSON objects with a fixed root shape:

```json
{
  "schema_version": "1.0",
  "page": {},
  "globals": {},
  "breakpoints": {},
  "tree": {}
}
```

## Root Object

`schema_version` is a version string used by future migrations.

`page` stores public page metadata:

- `slug`
- `title`
- `status`: `draft`, `published`, or `archived`

`globals` links shared site regions and tokens:

- `header_id`
- `footer_id`
- `theme_tokens`

`breakpoints` defines responsive targets:

- `desktop`
- `tablet`
- `mobile`

`tree` is the root element and must be type `page`.

## Element Object

Every element uses:

```json
{
  "id": "section_hero",
  "type": "section",
  "name": "Hero",
  "children": [],
  "settings": {
    "content": {},
    "style": {},
    "advanced": {},
    "responsive": {}
  }
}
```

Allowed element types:

- `page`
- `section`
- `container`
- `grid`
- `column`
- `heading`
- `text`
- `image`
- `button`
- `link`
- `icon`
- `nav`
- `form`
- `pricing_card`
- `faq`
- `testimonial`
- `code_snippet`
- `dynamic_text`
- `repeater`

Container-capable elements are `page`, `section`, `container`, `grid`, `column`, `nav`, `form`, and `repeater`.

## Settings

`content` contains visible data:

- `text`
- `image_path`
- `alt_text`
- `button_text`
- `button_url`
- `dynamic_tag`
- arrays such as FAQ items or repeater rows

`style` contains only allowlisted visual properties:

- `display`
- `flex_direction`
- `justify_content`
- `align_items`
- `gap`
- `width`
- `max_width`
- `grid_template_columns`
- `color`
- `background_color`
- `typography`
- `border`
- `shadow`
- `radius`

`advanced` contains safe non-content controls:

- `margin`
- `padding`
- `z_index`
- `custom_classes`
- `visibility`
- `anchor_id`

`responsive` contains breakpoint overrides:

```json
{
  "mobile": {
    "style": {
      "grid_template_columns": "1fr"
    },
    "advanced": {
      "padding": {
        "top": "72px",
        "right": "18px",
        "bottom": "56px",
        "left": "18px"
      }
    }
  }
}
```

## Dynamic Tags

Dynamic tags are placeholders only. They are not PHP code and must be resolved later by a whitelist-based renderer.

Allowed tags:

- `{{site.name}}`
- `{{site.tagline}}`
- `{{page.title}}`
- `{{page.slug}}`
- `{{user.email}}`
- `{{license.plan}}`
- `{{date.year}}`
- `{{date.today}}`

Unknown tags are rejected.

## Rejected Content

The validator rejects:

- unknown element types
- invalid child structures
- unapproved settings groups
- unapproved style properties
- unsafe URLs such as `javascript:`
- script tags
- event handler attributes
- arbitrary PHP tags
- unsafe media paths
- unapproved dynamic tags

See `examples/builder_pro_sample_page.json` for a complete valid sample.
