# SentinelBuilder Pro Drag/Drop Engine

Builder-Pro-4 adds the first JSON-tree drag/drop layer for SentinelBuilder Pro. It keeps the editor raw PHP plus vanilla JavaScript and stores all changes in the existing `builder_pages` JSON document.

## Widget Palette

The Elements tab exposes draggable widget cards for common Builder Pro nodes:

- Section
- Container
- Grid
- Column
- Heading
- Text
- Image
- Button
- Feature Grid
- Pricing
- FAQ
- CTA
- Code Snippet

Each card carries a `data-sbp-widget-type` value and can be dragged or clicked. Dragging a card into the Navigator inserts that widget into the drop target when the parent/child relationship is valid. Clicking a card is the fallback path and adds it to the currently selected parent.

Because the Elements palette and Navigator are separate tabs, the Elements tab also includes a selected-parent drop zone. Dragging a widget card onto that zone inserts it into the currently selected section, container, column, or page-content node.

Builder-Pro-4F also supports free canvas drops into the same-origin preview iframe. The parent shell announces active widget drags to the iframe, the preview calculates before/inside/after placement from the pointer location, then the parent calls `add_node` with the chosen target node and placement.

## Valid Placement Rules

Placement is validated in PHP before saving.

- `page_content` accepts sections and containers.
- Sections and containers accept common content widgets.
- Grids accept columns.
- Columns accept layout/content widgets.
- Footer columns accept footer-safe links, text, buttons, navs, and logo elements.
- Headings, text, buttons, nav items, and other leaf widgets do not accept sections or arbitrary nested children.

Invalid drops return a JSON error and do not modify `builder_pages`.

## Navigator Reorder

Navigator rows include drag handles and move controls. Existing elements can be reordered or moved into another valid parent. The API rejects root-page moves, cyclic nesting, and invalid child placement.

The Up/Down controls are intentionally kept as a reliable keyboard/mouse fallback for browsers where HTML5 drag events are awkward inside admin shells.

## API Actions

`/admin/builder-pro-api.php` supports:

- `add_node`: creates a default widget node, inserts it under a valid parent or before/after a canvas target, validates the full page JSON, and saves the selected slug.
- `move_node`: moves an existing node, rejects cycles and invalid nesting, validates the full page JSON, and saves the selected slug.
- `delete_node`: removes a selected page-content block, rejects protected global frame nodes, validates the full page JSON, and saves the selected slug.

These actions require admin login, POST, CSRF, and return JSON only.

## Widget Rendering Repair

Builder-Pro-4G strengthens the default dropped-widget templates so inserted headings, text, buttons, image placeholders, feature grids, pricing blocks, FAQ blocks, CTA blocks, and code snippets render as useful starter blocks instead of collapsed or broken output.

## Preservation

Builder-Pro-4 preserves the Builder-Pro-3J click-to-edit and inline-editing flow. After add or move, the preview refreshes, the edited JSON remains selected where practical, and Save Element continues to persist selected-node edits through `save_node`.
