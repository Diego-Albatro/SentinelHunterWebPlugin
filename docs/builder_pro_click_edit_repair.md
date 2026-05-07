# Builder-Pro-3I2 Click-to-Edit Repair

Builder-Pro-3I2 repairs the browser path that turns the preview iframe into a selectable editing canvas.

## Root Cause

The renderer and `save_node` API already existed, but the iframe-to-parent bridge was brittle. The parent builder required strict iframe `WindowProxy` equality before accepting a selection message. After sandboxed preview loads and refreshes, that check can reject a valid same-origin message, so preview clicks never reached the sidebar inspector.

## Repaired Flow

1. The Builder Pro preview renders editable elements with:
   - `data-sbp-node-id`
   - `data-sbp-node-type`
   - `data-sbp-node-name`
   - `data-sbp-editable="1"`
2. The preview script listens for clicks on the closest editable element.
3. Preview clicks prevent normal navigation/form submission and send `sbp-node-selected` to the parent window.
4. The parent accepts same-origin, valid-shaped messages and selects the matching JSON node.
5. The sidebar switches to Content and populates fields from the selected node.
6. Field edits mark the builder Unsaved and can send a client-side preview patch.
7. Save sends the selected node patch through `save_node`.
8. The API validates the patch, validates the full page JSON, saves the selected slug, and refreshes preview.

## Safety Rules

- Preview mode is read-only until Save.
- Links and forms in the preview are blocked from normal navigation/submission.
- `save_node` requires admin login and CSRF.
- Patches are validated before saving.
- Unsafe URLs such as `javascript:` are rejected.
- Public pages are not changed by Builder-Pro-3I2.
