# Builder Pro Style Controls

Builder-Pro-5 adds a usable Style tab for selected Builder Pro nodes. The controls write to the selected node JSON, patch the preview iframe immediately, and persist through the existing `save_node` flow after full page validation.

## Style Groups

- Typography: font size, font weight, line height, letter spacing, text align, text transform, and text color.
- Color: safe hex background color.
- Layout: display, flex direction, justify content, align items, gap, width, max width, height, and object fit.
- Spacing: margin and padding side controls.
- Border: border width/style/color, radius, border radius, and allowlisted shadow presets.

## Responsive Behavior

The device buttons control where Style tab edits are written:

- Desktop writes base `settings.style` and `settings.advanced` values.
- Tablet writes `settings.responsive.tablet.style` and `settings.responsive.tablet.advanced`.
- Mobile writes `settings.responsive.mobile.style` and `settings.responsive.mobile.advanced`.

The preview is patched live for the active selected element. Saving uses the existing `save_node` endpoint and persists the responsive values with the rest of the selected node patch.

## Safety

Style values remain allowlisted by the Builder Pro validator. Colors are hex-only. URLs are not accepted as style values except for safe relative media paths in background image controls. Shadow controls use presets instead of arbitrary `box-shadow` strings.
