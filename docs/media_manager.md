# SentinelHunter Media Manager

CMS-7 upgrades the admin media system for raw PHP + MySQL hosting. It keeps uploads simple and safe while making images easier to find, inspect, replace, and select from Site Builder fields.

## Admin Pages

- `/admin/media.php`: searchable media grid with category/status filters, thumbnails, path copy, usage links, replacement links, and archive/unarchive actions.
- `/admin/media_upload.php`: safe upload form with client-side preview and the original server-side validation.
- `/admin/media-edit.php?id=123`: edit title, alt text, and category metadata.
- `/admin/media-usage.php?id=123`: inspect references in section `image_path`, `background_image`, `content_json`, and theme setting values.
- `/admin/media-replace.php?id=123`: upload a replacement image, archive the old row, and record the replacement relation.

All media manager pages require admin login.

## Database Changes

CMS-7 adds metadata fields to `media_assets`:

- `title`
- `is_archived`
- `replaced_by_asset_id`
- `updated_at`

The migration is additive and idempotent. It does not drop rows, remove files, or touch license/user/order tables.

## Upload Rules

Allowed file types:

- jpg
- jpeg
- png
- webp

Blocked in CMS-7:

- svg
- php/phtml
- html/js
- exe/bat/sh
- any non-image MIME mismatch

Images are limited to 5MB, MIME is checked with `finfo`, filenames are randomized with `random_bytes`, and only relative web paths such as `/uploads/pages/example.webp` are stored.

## Archive and Replace

Archive is a soft-delete only. CMS-7 does not remove files from disk and does not hard delete database rows.

Replacement uploads create a new media row, archive the old row, and set `replaced_by_asset_id` when the CMS-7 columns are available. Existing page/theme references are not rewritten automatically; the usage page shows where an image is still referenced so the admin can update content deliberately.

## Media Picker

Section editor media pickers show active media by default, include title/category/alt context, and preview the selected image. Uploads still happen through `/admin/media_upload.php`.

## Limits

CMS-7 does not include hard delete, automatic global asset replacement, image cropping, image optimization, CDN integration, or image focal-point editing.
