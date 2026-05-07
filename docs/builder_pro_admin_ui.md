# SentinelBuilder Pro Admin UI Polish

Builder-Pro-3P turns `/admin/builder-pro.php` into a standalone full-screen builder shell. It intentionally does not add drag/drop or replace public page rendering.

## Layout

The builder uses its own document instead of the shared admin layout so the normal admin navigation does not crowd the editor. The page keeps existing admin authentication and CSRF behavior.

Main regions:

- Full-screen root: `.sbp-admin-shell`
- Top toolbar: page selector, status, device buttons, validate, refresh, save, preview, and back-to-admin controls
- Left sidebar: Elements, Content, Style, Advanced, Navigator, and JSON tabs
- Right canvas: centered renderer preview with desktop/tablet/mobile width modes

## Editor Behavior

Builder-Pro-3I makes Elements the default sidebar tab and moves the recursive tree into the Navigator tab. Clicking the preview canvas or a Navigator row selects the matching JSON node, opens the Content inspector, and fills common fields for logo, nav item, button, heading, text, image, section, footer, pricing, FAQ, and code snippet elements.

Content, Style, and Advanced tabs edit common allowlisted schema fields. The JSON tab remains available for advanced direct schema editing, but it is not the primary workflow.

## Preview

Preview output still comes from `app/builder_pro_renderer.php` through the existing API. Refresh Preview re-renders the current JSON. Device mode buttons only change the preview frame width in the admin shell.

Builder-Pro-3P3 makes the page selector storage-aware. Changing the dropdown reloads the builder with `?page=<slug>`, and the toolbar distinguishes `Storage Ready`, `Missing Page Record`, and `Sample Mode`.

## Asset Loading

Builder-Pro-3P2 moves the builder UI into dedicated static assets:

- `/assets/css/builder-pro.css`
- `/assets/js/builder-pro.js`

This keeps the shell compatible with the project CSP, which allows same-origin static scripts and styles but blocks inline scripts and styles. The builder still does not modify `public/assets/css/style.css`, `public/assets/js/app.js`, public pages, license API files, or scanner files.
