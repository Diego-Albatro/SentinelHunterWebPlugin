# SentinelBuilder Pro Page Storage

Builder-Pro-3P3 makes Builder Pro page switching real by storing one Builder Pro JSON document per page slug in the optional `builder_pages` table.

## Known Slugs

Builder Pro supports these starter pages:

- `home`
- `product`
- `pricing`
- `pilot_review`
- `docs`
- `contact`
- `login`
- `register`
- `dashboard`

Each seeded page has matching `page.slug`, a page-specific title, and starter content for that route.

## Seed Command

Run after `database/phase_builder_pro1_schema.sql` has been imported:

```powershell
F:\php82_cli\php.exe scripts\builder_pro_seed_pages.php
```

Default behavior preserves existing rows. To refresh seed-owned defaults, run:

```powershell
F:\php82_cli\php.exe scripts\builder_pro_seed_pages.php --update
```

The script prints inserted, preserved, and updated counts. It does not print secrets.

## Storage States

The builder toolbar can show:

- `Storage Ready`: `builder_pages` exists and the selected slug has a row.
- `Missing Page Record`: `builder_pages` exists, but the selected slug has not been seeded or saved.
- `Sample Mode`: `builder_pages` is not installed.
- `Storage Error`: storage could not be read safely.

If a page is missing, Builder Pro uses page-specific starter JSON rather than silently showing the Home sample for every slug.

## Save Behavior

Saving writes the selected slug into `builder_pages`. If the table is missing, save returns a clear setup error instead of pretending success.
