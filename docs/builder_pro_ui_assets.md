# SentinelBuilder Pro UI Assets

Builder-Pro-3P2 fixes the Builder Pro shell rendering by moving the editor CSS and JavaScript out of `public/admin/builder-pro.php` and into static same-origin assets.

## Files

- `public/assets/css/builder-pro.css`
- `public/assets/js/builder-pro.js`

The public global assets remain untouched:

- `public/assets/css/style.css`
- `public/assets/js/app.js`

## Why This Exists

The project sends a strict Content Security Policy:

- `script-src 'self'`
- `style-src 'self'`

Inline `<style>` and inline `<script>` blocks can be blocked by the browser. Builder-Pro-3P relied on inline CSS/JS, which could make the page appear as raw unstyled HTML. Builder-Pro-3P2 loads static same-origin assets instead.

## Preview Flow

The builder iframe uses `/admin/builder-pro-preview.php`, which is admin-only and frameable by the same origin for the Builder Pro shell. Refresh Preview posts the current JSON to `builder-pro-api.php`; the API validates and renders it, stores a short-lived preview result in the admin session, and returns a preview URL.

The preview route serves generated renderer CSS as a same-origin CSS response when requested with `asset=css`, avoiding inline preview CSS.

Builder-Pro-3P3 keeps the same static asset flow while making preview URLs page-aware. `/admin/builder-pro-preview.php?page=product` now loads the `product` Builder Pro JSON row when it exists, or a product-specific starter JSON if the record has not been seeded yet.

## Security

Builder Pro still requires admin login, CSRF for API mutations, Builder-Pro JSON validation, and the safe PHP renderer. No license API, scanner, `.env`, public pages, or global public CSS/JS files are changed by this UI asset split.
