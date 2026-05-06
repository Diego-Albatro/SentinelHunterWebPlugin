# SentinelHunter Final Deployment Runbook

This runbook prepares the raw PHP + MySQL SentinelHunter website/license portal for cPanel deployment. It does not deploy the site by itself.

## 1. Local Final QA

Use the working PHP CLI:

```text
F:\php82_cli\php.exe
```

Run, in order:

```text
F:\php82_cli\php.exe scripts\cms1_smoke_test.php
F:\php82_cli\php.exe scripts\cms2_smoke_test.php
F:\php82_cli\php.exe scripts\cms3_smoke_test.php
F:\php82_cli\php.exe scripts\cms4_smoke_test.php
F:\php82_cli\php.exe scripts\cms5_smoke_test.php
F:\php82_cli\php.exe scripts\cms6_smoke_test.php
F:\php82_cli\php.exe scripts\cms7_smoke_test.php
F:\php82_cli\php.exe scripts\cms8_final_qa.php
```

Then build a local deployment package:

```text
F:\php82_cli\php.exe scripts\build_deploy_package.php
```

Review the generated `deploy_builds/sentinelhunter_site_<timestamp>/DEPLOY_MANIFEST.json`.

## 2. cPanel Upload Shape

Recommended public document root:

```text
/home/loopteck/sentinelhunter.loopteck.com/public
```

Subdomains:

- `sentinelhunter.loopteck.com` should point to the package `public/` directory.
- `api.loopteck.com` can point to the same `public/` directory so `/api/license/...` resolves to the same API endpoints.

Keep these outside direct web access whenever cPanel allows it:

- `app/`
- `database/`
- `docs/`
- `scripts/`
- `.env`

If cPanel forces the project root to be public, keep the root `.htaccess` in place. It denies private directories and routes public requests into `public/`.

## 3. Production Environment

Create `.env` manually on the server from `.env.example`.

Never upload the local `.env`.

Production values:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_FORCE_HTTPS=true` after HTTPS works
- database host/name/user/password from cPanel
- long random values for `LICENSE_HASH_SECRET`, `LICENSE_RESPONSE_SECRET`, and `DEVICE_HASH_SECRET`

Do not paste secrets into tickets, screenshots, docs, manifests, or build logs.

## 4. Database Import and Migrations

Fresh install:

1. Import `database/schema.sql`.
2. Import `database/seed_phase2_plans.sql`.
3. Run `scripts/seed_admin.php` from PHP CLI.

Existing install:

1. Back up the database.
2. Import `database/phase3_schema.sql` only if Phase 3 tables are missing.
3. Import `database/phase_cms1_schema.sql`.
4. Import `database/phase_cms5_schema.sql`.
5. Import `database/phase_cms7_schema.sql`.
6. Run `scripts/cms1_seed_content.php`.
7. Run smoke tests and `scripts/cms8_final_qa.php`.

## 5. File Permissions

Use standard shared-hosting permissions unless the host requires otherwise:

- directories: `755`
- files: `644`

Confirm `public/uploads/.htaccess` remains in place so uploads cannot execute scripts.

## 6. Sanity Checks After Upload

Public pages:

- `/`
- `/product.php`
- `/pricing.php`
- `/pilot-review.php`
- `/docs.php`
- `/contact.php`
- `/login.php`
- `/register.php`

Admin/CMS:

- `/admin/login.php`
- `/admin/site-builder.php?page=home`
- `/admin/theme-builder.php`
- `/admin/site-revisions.php`
- `/admin/media.php`

License API:

- `GET /api/license/activate.php` should return JSON `method_not_allowed`.
- `POST /api/license/activate.php` should accept JSON only.
- `POST /api/license/verify.php` should accept JSON only.
- `POST /api/license/deactivate.php` should accept JSON only.

## 7. Rollback Summary

Before upload:

- back up current files
- back up the database
- keep the previous deployment package

If deployment fails:

1. Restore the previous file package.
2. Restore the database backup if migrations caused the issue.
3. Confirm license/customer/order data is not deleted manually.
4. Use public fallback content if CMS tables are temporarily unavailable.
