# SentinelHunter Revision History

CMS-5 adds revision history for editable website records. It stores snapshots in the `site_revisions` table and keeps the website raw PHP + MySQL for shared hosting.

## Migration

For existing installs, import:

```text
database/phase_cms5_schema.sql
```

Fresh installs include `site_revisions` in `database/schema.sql`.

## What Gets Snapshotted

CMS-5 creates snapshots before:

- page metadata updates
- section updates
- section enable/disable changes
- section duplication
- section ordering changes
- theme builder saves
- theme builder group resets

Snapshots are CMS-only. They do not include `.env`, secrets, license keys, device fingerprints, user passwords, or license API records.

## Admin Pages

Revision list:

```text
/admin/site-revisions.php
```

Revision detail:

```text
/admin/site-revision-view.php?id=123
```

Both pages require admin login.

## Restore Behavior

Supported restore types:

- section snapshots into `site_sections`
- page snapshots into `site_pages`
- theme group snapshots into `site_theme_settings`
- page order snapshots into section `sort_order`

Restore uses a CSRF-protected POST and writes an audit log entry.

## Limits

CMS-5 does not restore uploaded media files. It also does not provide a visual diff viewer, a full undo/redo stack, or scheduled database backups.
