# SentinelHunter Site Preview

CMS-3 adds a live preview experience to the raw PHP site builder. It does not add a frontend framework, a drag-and-drop canvas, or public editing controls.

## Builder Preview

Open the builder from the admin panel:

```text
/admin/site-builder.php?page=home
```

The builder shows a split layout:

- left side: section controls, add section, drag/drop ordering, duplicate, enable/disable, and edit actions
- right side: an iframe preview of the selected public page

The iframe loads through:

```text
/admin/site-preview.php?page=home&cms_preview=1
```

The preview route requires admin login and only includes the matching public page in read-only preview mode.

## Section Highlighting

Section preview buttons add a safe selected-section query value:

```text
cms_preview=1&cms_section=hero
```

Public sections that have CMS records can render:

- `data-cms-section="section_key"`
- `cms-preview-section`
- `is-cms-preview-selected` for the selected section

If a section has no CMS record or fallback content is being used, preview markers are skipped safely.

## Admin Edit Overlays

When an authenticated admin views a preview, editable CMS sections can show a small edit link. The link points to:

```text
/admin/site-editor-section.php?id=<section_id>
```

The overlay is hidden for non-admin visitors. Preview mode does not expose admin links to logged-out users.

## Safety Rules

Preview mode is read-only. It must not:

- write database records
- bypass customer login
- bypass admin login
- bypass CSRF on forms
- expose secrets
- change license API behavior

Dashboard preview still respects the customer login guard. The license API remains unchanged.

## Limits

CMS-3 is still a preview foundation. It does not include:

- full in-place frontend editing
- WYSIWYG rich text
- revision history
- undo/redo
- advanced theme generation
