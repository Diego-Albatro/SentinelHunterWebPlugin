# Builder-Pro-4F Free Canvas Drag/Drop

Builder-Pro-4F repairs the drag chain between the Elements palette and the rendered preview iframe.

## Flow

1. A widget card starts a native HTML5 drag in the parent builder shell.
2. The parent stores the active widget type and sends `sbp-drag-start` to the same-origin preview iframe.
3. Preview-mode rendered elements expose `data-sbp-node-id`, `data-sbp-node-type`, and valid containers expose `data-sbp-drop-target="1"`.
4. The preview iframe listens for dragover/drop events, calculates `before`, `inside`, or `after` from the pointer position, and displays an editor-only drop indicator.
5. On drop, the iframe posts `sbp-widget-dropped` to the parent with widget type, target node id, and placement.
6. The parent calls `add_node`; PHP validates placement and saves the updated `builder_pages` JSON.
7. Navigator and preview refresh, and the new node is selected for inline editing.

Builder-Pro-4G keeps this free-canvas flow and improves the node templates that `add_node` creates. Dropped widgets now render as visible starter blocks, and selected normal content blocks can be deleted with `delete_node`.

## Placement

- `inside` inserts as a child of the target node.
- `before` inserts as a sibling before the target node.
- `after` inserts as a sibling after the target node.

Invalid placements, such as dropping a section inside a heading, are rejected before saving.

## Safety

The canvas drop metadata and drop indicators are only emitted for Builder Pro preview/admin rendering. Public pages are unchanged, and all mutations still require admin login, POST, CSRF, widget type validation, parent/child validation, and full JSON validation before persistence.
