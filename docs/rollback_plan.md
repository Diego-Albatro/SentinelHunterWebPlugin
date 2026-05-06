# SentinelHunter Rollback Plan

Use this plan before any live cPanel upload or database migration.

## Before Upload

- Back up the current production file tree.
- Back up the production database from cPanel/phpMyAdmin.
- Save the previous known-good deployment package.
- Confirm the new package does not include `.env`.
- Confirm no raw license keys, secrets, or private DB exports are in the package.

## File Rollback

If the new upload breaks the site:

1. Put the site in a maintenance window if available.
2. Restore the previous production file package.
3. Keep the current production `.env`; do not replace it with a local file.
4. Confirm `public/` remains the document root.
5. Confirm `public/uploads/.htaccess` still blocks script execution.

## Database Rollback

If a migration causes a production issue:

1. Stop further admin edits.
2. Restore the pre-migration database backup.
3. Re-run the appropriate smoke tests.
4. Confirm customer, license, order, and activation data is present.

Do not manually delete license/customer/order data during rollback.

## CMS Fallback

Public pages are designed to fall back to `app/site_content.php` and `app/theme.php` if CMS content cannot be loaded. If CMS tables are temporarily unavailable, restore the database backup or disable database access only as a short emergency measure while the rollback is completed.

## What Rollback Does Not Cover

- Payment systems, because payment checkout is not part of this site yet.
- Scanner/EXE/CLI artifacts, because they are outside this website deployment.
- Code signing or packaged scanner rebuilds.
