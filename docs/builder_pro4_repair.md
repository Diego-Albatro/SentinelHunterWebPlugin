# Builder-Pro-4R Repair Notes

Builder-Pro-4R repairs practical editor usability issues found after the first drag/drop pass.

## Root Cause

- Canvas iframe drag/drop is constrained by iframe event boundaries, so the earlier implementation over-relied on Navigator and a small selected-parent target.
- The Media tab did not load `media_assets`, so uploaded images could not be selected from the builder.
- Image and background fields existed only partially; style controls such as width, object fit, and background sizing were not exposed or live-patched into the preview.
- Imported CMS fallback placeholders were too large and used debug-like copy, making preserved structured content look broken.

## Repair

- Elements cards now clearly say “Drag or click to add.”
- The selected-parent drop zone names the active target and supports drag or click-to-add.
- Navigator reorder/move remains the reliable structure tool.
- Media cards can set selected image or selected background.
- Image/background style fields live-patch the iframe preview before saving.
- The renderer emits safe image and background CSS only after validation.
- Structured fallback placeholders are smaller and use editor-facing language instead of debug text.

Canvas drag/drop remains intentionally limited in this phase. Add-to-selected and Navigator reorder are the approved reliable workflows before a later dedicated canvas drop-zone engine.
