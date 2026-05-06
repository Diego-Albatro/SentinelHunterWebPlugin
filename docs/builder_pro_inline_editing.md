# Builder-Pro-3J Inline Editing

Builder-Pro-3J adds inline canvas editing and live sidebar-to-preview binding for common text fields.

## Inline Canvas Flow

In Builder Pro preview mode, rendered text fields receive editor-only markers:

- `data-sbp-content-field`
- `data-sbp-inline-editable="1"`

Clicking a heading, text block, button label, logo text, or nav item selects the owning Builder Pro node. The field can then receive focus directly inside the iframe preview. Input events send an `sbp-inline-field-updated` message to the parent builder, which updates local JSON, syncs the sidebar field, and marks the builder Unsaved.

No database write happens until Save Element is clicked.

## Sidebar Live Binding

When a supported sidebar Content field changes, the parent builder updates local JSON and sends `sbp-apply-preview-patch` into the iframe. The preview applies the patch to matching `[data-sbp-content-field]` elements without reloading.

Supported live fields include:

- heading/text `text`
- button `button_text`
- logo `text` and `tagline`
- nav/link `text`
- image `image_path` and `alt_text` where practical

URL fields remain sidebar-only and are validated on save.

## Save Behavior

Save Element sends the selected node patch through `save_node`. The API requires admin login and CSRF, validates the patch, validates the full Builder Pro JSON, and saves the selected page slug.

## Safety

- Preview links/forms are blocked during editing.
- Paste is plain-text only.
- Inline editing never executes HTML.
- Unsafe strings and `javascript:` URLs are rejected by validation before persistence.
- Inline markers are preview/admin-only and are not emitted for future public rendering.
