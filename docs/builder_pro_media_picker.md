# Builder Pro Media Picker

Builder-Pro-4H replaces primary raw image-path editing with selected-node media controls inside the Builder Pro admin shell.

## Image Nodes

When an `image` or `logo` node is selected, the Content inspector shows:

- a selected-image thumbnail or placeholder
- Choose from Media Library
- Upload Image
- Clear Image
- Alt Text
- Image Link URL
- a read-only Image Path field for verification

Selecting media applies the media asset path to `settings.content.image_path`, updates the iframe preview immediately, marks the editor unsaved, and persists through the existing `save_node` flow.

## Backgrounds

For section-like nodes (`page_content`, `section`, `container`, `grid`, `column`, `footer_column`), the Style inspector exposes background media actions. Choosing a media item applies `settings.style.background_image` and starter background display settings.

## APIs

`builder-pro-api.php` keeps JSON-only, POST-only, CSRF-protected actions:

- `list_media` returns active safe media assets from `media_assets`.
- `upload_media` accepts JPG, JPEG, PNG, and WebP files through the existing CMS media upload helper, stores them under `/uploads/<category>/`, creates a `media_assets` row, and returns the safe media object.

Uploads are limited to 5MB and rejected when extension, MIME type, upload verification, or Builder Pro media path validation fails.

## Security

Builder Pro does not execute uploaded files. SVG, PHP, HTML, JavaScript, EXE, path traversal, and `javascript:` media paths are rejected. The preview renderer still validates media paths before output and shows an editor-only placeholder when an image node has no safe image path.
