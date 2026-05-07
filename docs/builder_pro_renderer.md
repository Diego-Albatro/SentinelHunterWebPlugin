# SentinelBuilder Pro PHP Renderer

Builder-Pro-2 adds a PHP rendering layer for validated SentinelBuilder Pro JSON. It does not add a UI, drag/drop behavior, public page integration, deployment steps, or database changes.

## Purpose

The renderer converts Builder Pro page JSON into:

```php
[
    'ok' => true,
    'html' => '<div>...</div>',
    'css' => '.sbp-id-section_hero{...}',
    'warnings' => [],
]
```

Invalid input returns:

```php
[
    'ok' => false,
    'html' => '',
    'css' => '',
    'errors' => ['...'],
]
```

## Render Flow

`builder_pro_render_page($data, $context)` accepts decoded JSON arrays or JSON strings. It runs the Builder-Pro-1 validator before rendering. If validation passes, it recursively walks the tree:

```text
page -> section -> container/grid -> column -> widget
```

Supported element types:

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

## CSS Strategy

Each element gets deterministic classes:

```text
sbp-el sbp-type-section sbp-id-section_hero
```

The renderer emits CSS rules for allowlisted settings only. It does not output raw arbitrary CSS from JSON.

Supported safe CSS mappings include:

- display
- flex direction
- justify content
- align items
- gap
- width and max-width
- grid template columns
- color and background color
- typography
- border radius
- border
- safe shadow presets
- margin, padding, and z-index from advanced settings

## Responsive Rendering

Responsive overrides are rendered into media queries:

- desktop: `@media (min-width:1025px)`
- tablet: `@media (min-width:681px) and (max-width:1024px)`
- mobile: `@media (max-width:680px)`

Only validated `style` and `advanced` overrides are rendered.

## Dynamic Tags

Dynamic tags are resolved by `app/builder_pro_dynamic_tags.php`. They are whitelist-only placeholders, not executable code.

Supported tags:

- `{{site.name}}`
- `{{site.tagline}}`
- `{{page.title}}`
- `{{page.slug}}`
- `{{user.email}}`
- `{{license.plan}}`
- `{{date.year}}`
- `{{date.today}}`

Missing values render as an empty string or safe fallback. Unknown tags are rejected by validation.

## Security Rules

The renderer:

- validates before rendering
- escapes all text and attributes
- validates URLs before output
- validates media paths before image output
- escapes code snippets inside `<pre><code>`
- resolves only approved dynamic tags
- skips unknown types through validation failure
- emits only allowlisted CSS properties
- rejects script tags, event handlers, `javascript:` URLs, and PHP tags before rendering

## Future Integration

Builder-Pro-3 can use this renderer as the public rendering boundary and admin preview engine. Public pages should only integrate Builder Pro JSON after the admin builder shell, storage lifecycle, draft/publish flow, and fallback strategy are designed.

## Builder-Pro-3H Preview Parity Layer

Builder-Pro-3H adds a scoped preview parity layer through `app/builder_pro_preview_css.php` and `app/builder_pro_components.php`.

- Preview CSS is scoped to `.sbp-rendered-page` and editor-only affordances are scoped to `.sbp-editor-preview`.
- CMS-derived structured arrays render through component helpers instead of visible raw JSON.
- Complex missing visuals use safe radar/dashboard/media placeholders.
- Code snippets remain escaped and are never executed.
