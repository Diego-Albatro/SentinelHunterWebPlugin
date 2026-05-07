# Builder-Pro-4G Widget Rendering

Builder-Pro-4G repairs the first drag/drop output layer. Widgets dropped from the Elements palette now use stronger starter JSON templates, render as visible Builder Pro blocks, and can be removed through a validated `delete_node` API action.

## Starter Widgets

- Heading renders with `New Heading`, visible typography, and inline editing markers.
- Text renders as a readable paragraph with starter copy.
- Button renders as a red SentinelHunter-style action button.
- Image stores an empty `image_path` by default and renders an editor-only image placeholder instead of a broken `<img>`.
- Section, container, grid, and column render editor-only empty states when they have no children.
- Feature Grid, Pricing, FAQ, CTA, and Code Snippet widgets seed practical starter component data instead of empty raw output.

## Delete Block

The selected-element card includes a `Delete Block` action. The button calls `builder-pro-api.php` with `action=delete_node`, the current page slug, and the selected node id.

The delete flow:

1. Requires admin login and CSRF.
2. Rejects the root page.
3. Rejects protected `global_header` and `global_footer` nodes.
4. Removes the selected page-content node recursively.
5. Validates the full Builder Pro JSON tree.
6. Saves the selected `builder_pages` row.
7. Refreshes the preview and Navigator.

## Media Controls

Builder-Pro-4H keeps image placeholders from Builder-Pro-4G, but the primary image workflow is now the Builder Pro media control instead of typing a path. Image and logo nodes expose a thumbnail, media-library picker, upload button, clear action, alt text, and link URL. The raw `image_path` remains visible as a read-only verification field.

Section-like nodes use the same media picker for safe background images. Media choices live-patch the preview first, then persist through the existing `save_node` validation flow.

## Security

Widget templates remain within the Builder Pro schema and validator. Code snippets are escaped by the component renderer, media paths are validated, URLs are validated, and the public PHP pages remain unchanged.
