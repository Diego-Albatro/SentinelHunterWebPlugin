# Builder Pro Media and Image Controls

Builder-Pro-4R adds a practical media workflow to the isolated SentinelBuilder Pro admin shell.

## Media Tab

The Media tab loads active rows from the existing `media_assets` table through the authenticated Builder Pro JSON API. Each media card shows a thumbnail, title/original filename, category, and relative path.

Actions:

- **Set as image** writes the media path to `settings.content.image_path` on the selected node.
- **Set as background** writes the media path to `settings.style.background_image` and applies safe default background sizing values.

The media endpoint is admin-only, POST-only, CSRF-protected, and only returns safe relative image paths already accepted by Builder Pro validation.

## Image Controls

Image nodes expose:

- `image_path`
- `alt_text`
- optional `link_url`
- `width`
- `max_width`
- `height`
- `object_fit`
- `border_radius`

Sidebar edits update local Builder Pro JSON immediately, patch the iframe preview where practical, and remain unsaved until Save Element is clicked.

## Background Controls

Sections, containers, columns, and page-content nodes can use safe background controls:

- `background_image`
- `background_size`
- `background_position`
- `background_repeat`
- `background_color`

The renderer only emits `background-image` for validated relative media paths. Unsafe URL and CSS values are rejected by the validator before save.
