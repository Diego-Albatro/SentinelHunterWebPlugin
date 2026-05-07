# Builder-Pro-3I Click-To-Edit

Builder-Pro-3I makes the Builder Pro preview behave like an editor canvas while keeping the public site unchanged.

## Preview Selection

Builder Pro preview rendering can add editor-only metadata when rendered from the admin preview context:

- `data-sbp-node-id`
- `data-sbp-node-type`
- `data-sbp-node-name`
- `data-sbp-editable="1"`

The preview route loads the CSP-safe static Builder Pro JavaScript file. In preview mode that script prevents link navigation and form submission, then sends a `postMessage` event to the parent builder when an editable element is clicked.

## Sidebar Inspector

The parent builder listens for `sbp-node-selected` messages from its iframe, selects the matching JSON node, highlights the Navigator row, and opens the Content inspector.

The inspector prioritizes common fields for selected node types:

- logo text, URL, image, alt text
- nav item text and URL
- button text and URL
- heading/text content
- image path and alt text
- pricing card name/price
- code snippet label/code
- section/container/grid metadata and safe style controls

Unsupported element types show a safe message and remain editable through Advanced JSON.

## Saving One Element

The API action `save_node` accepts a selected node id and a patch object. It loads the selected Builder Pro page, finds the node recursively, applies the patch, validates the full page JSON, then saves the page only if validation passes.

Unsafe patches, missing ids, script tags, `javascript:` URLs, and invalid style values are rejected before storage.

## Preview Style

Builder-Pro-3I reduces always-on editor noise:

- default elements have transparent outlines
- hover shows a subtle outline
- selected elements show a clear red outline
- labels appear only on hover/selected

These styles are scoped to `.sbp-editor-preview` and are not intended for future public rendering.
