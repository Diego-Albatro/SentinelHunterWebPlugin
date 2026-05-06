# SentinelHunter Deployment Checklist

## Hosting

- Use PHP 8.2 or newer.
- Set the cPanel document root to `public/` whenever possible.
- Keep `app/`, `database/`, `scripts/`, `.env`, `.git`, and docs outside public web access when possible.
- If the project root must be the document root, confirm the root `.htaccess` denies private paths and routes public traffic into `public/`.
- Enable HTTPS before production license use.
- Enable HSTS only after HTTPS is confirmed working.

## Database

- Create the MySQL database and database user.
- Import `database/schema.sql`.
- Import `database/seed_phase2_plans.sql`.
- Back up the database before production changes.

## Environment

- Create `.env` from `.env.example`.
- Set database credentials.
- Set `APP_ENV=production`.
- Set `APP_DEBUG=false`.
- Set `APP_FORCE_HTTPS=true` after HTTPS is active.
- Generate long random values for:
  - `LICENSE_HASH_SECRET`
  - `LICENSE_RESPONSE_SECRET`
  - `DEVICE_HASH_SECRET`
- Confirm `.env` is not committed.

## Admin Setup

- Run the admin seed script from PHP CLI only.
- Use a strong initial admin password.
- Confirm at least one active admin exists.
- Keep `scripts/` out of public web access.

## Validation

- Run PHP lint for changed files.
- Run `scripts/phase55_security_check.php`.
- Test public pages:
  - `/`
  - `/pricing.php`
  - `/product.php`
  - `/pilot-review.php`
  - `/docs.php`
  - `/contact.php`
- Test contact form submission.
- Test customer register, login, dashboard, and logout.
- Test admin login and dashboard.
- Test admin license creation.
- Test license API JSON endpoints:
  - `POST /api/license/activate.php`
  - `POST /api/license/verify.php`
  - `POST /api/license/deactivate.php`
- Confirm GET requests to license API endpoints return JSON errors.

## Final Security Checks

- Confirm raw license keys are never stored.
- Confirm raw device fingerprints are never stored.
- Confirm API responses include signatures.
- Confirm production errors do not show stack traces.
- Confirm `.env`, `app/`, `database/`, `scripts/`, `.git`, SQL files, and docs are not web-accessible.
- Confirm no scanner, GUI, EXE, CLI, Python, or payment code is deployed as part of this website phase.

## CMS-8 Final Package

- Run all CMS smoke tests from CMS-1 through CMS-7.
- Run `scripts/cms8_final_qa.php`.
- Build the package with `scripts/build_deploy_package.php`.
- Review `DEPLOY_MANIFEST.json`.
- Follow `docs/final_deployment_runbook.md`.
- Use `docs/migration_order.md` for fresh or existing database updates.
- Keep `docs/rollback_plan.md` available before upload.
