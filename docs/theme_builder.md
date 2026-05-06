# SentinelHunter Theme Builder

CMS-4 adds a global Theme Builder to the raw PHP admin panel. It uses the existing `site_theme_settings` table and does not add WordPress, Elementor, Laravel, React, Vue, Node, or external frontend tooling.

## Admin URL

```text
/admin/theme-builder.php
```

The page requires admin login and uses CSRF for all updates.

## Editable Setting Groups

The Theme Builder supports:

- Brand Settings: site name, tagline, logo text, brand mark label, and main navigation CTA.
- Color Settings: primary, accent, background, surface, border, text, muted, danger, and success colors.
- Button / Shape Settings: button radius, card radius, input radius, glow strength, shadow strength, and border opacity.
- Typography / Layout Settings: safe font family choice, heading weight, container width, and section spacing.
- Footer Settings: footer tagline, footer CTA, footer disclaimer, and copyright text.
- Global CTA Settings: title, body, primary button, and secondary button defaults for future shared CTA rendering.

## Validation

CMS-4 does not allow arbitrary CSS. It validates:

- colors as hex only, such as `#ff2525` or `#fff`
- URLs as relative paths, anchors, `mailto:`, `tel:`, or HTTP(S)
- radii, glow, shadows, font choices, container width, and spacing through allowlists

Invalid values are rejected before saving.

## Public Rendering

Public pages keep falling back to:

- `app/theme.php`
- `app/site_content.php`

When database settings exist, the public layout can use:

- brand/site text
- navigation CTA text and URL
- footer text and CTA
- safe CSS variables rendered in the page head

The CSS variables are generated from known setting keys only.

## Safety

Theme Builder updates:

- require admin login
- require CSRF
- use PDO prepared statements
- write audit logs
- do not touch `.env`
- do not touch license API code
- do not change scanner files

## Limits

CMS-4 is not a full theme marketplace or frontend design canvas. It does not include:

- custom CSS textarea
- arbitrary JavaScript
- revision history
- undo/redo
- full frontend in-place editing
