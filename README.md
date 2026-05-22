# SentinelHunter Phase 5.5

Secure raw PHP 8.2+ foundation for the SentinelHunter product website and future license portal. Phase 5.5 hardens deployment readiness, file exposure protection, API behavior, and final validation. It does not add EXE/CLI integration, scanner enforcement, payment checkout, or new product features.

## Setup

1. Upload or clone the project files.
2. Copy `.env.example` to `.env`.
3. Fill in your local database values in `.env`.
4. Import `database/schema.sql` into MySQL.
5. Import `database/seed_phase2_plans.sql` into MySQL.
6. For existing Phase 2 installs, import `database/phase3_schema.sql`.
7. Seed the first admin with `scripts/seed_admin.php` from PHP CLI when needed.
8. Run `scripts/phase4a_smoke_test.php` from PHP CLI.
9. Run `scripts/phase4b1_smoke_test.php` from PHP CLI.
10. Run `scripts/phase4b2_smoke_test.php` from PHP CLI.
11. Run `scripts/phase5_smoke_test.php` from PHP CLI.
12. Run `scripts/phase55_security_check.php` from PHP CLI.
13. Review `docs/deployment_checklist.md`.
14. For CMS-enabled deployments, run `scripts/cms1_smoke_test.php` through `scripts/cms8_final_qa.php`.
15. Build a safe upload package with `scripts/build_deploy_package.php`.
16. Open the site through Apache/cPanel or the local PHP server command below.

## Local PHP Server

From the project root:

```bash
F:\php82_cli\php.exe -S 127.0.0.1:8000 -t public
```

Then open:

```text
http://127.0.0.1:8000/index.php
```

## cPanel Deployment Notes

- Use PHP 8.2 or newer.
- Prefer setting the website document root to the `public` directory.
- Keep `app`, `database`, `scripts`, `.env`, and README files out of direct public access. If your host must use the project root as the document root, the included root `.htaccess` denies sensitive paths and routes public page requests into `/public`.
- The root `.htaccess` also denies `.git`, docs, SQL/log/config-style files, and common backup/config extensions.
- Do not place `scripts/` in the public web root. The recommended public document root remains `public/`.
- Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_FORCE_HTTPS=true`, and `APP_URL=https://your-domain.example` after HTTPS is active.
- Set `LICENSE_HASH_SECRET`, `LICENSE_RESPONSE_SECRET`, and `DEVICE_HASH_SECRET` to long random values before production license use.
- HSTS is sent only when the app is in production, HTTPS is detected, and `APP_FORCE_HTTPS=true`.

## Editing Public Content

Most public page copy and button destinations are controlled from:

```text
app/site_content.php
```

Edit this file for:

- Site name and tagline
- Navigation items
- Hero headline, subtitle, and CTA buttons
- Product feature cards
- Pilot review offer sections
- Pricing cards
- Trust and scope disclaimers
- Docs blocks
- Contact page text

Theme values are controlled from:

```text
app/theme.php
```

Edit this file for the public theme name, theme class, color palette reference values, and glow/effect settings. The active frontend stylesheet is served from `public/assets/css/style.css` when the document root is `public`.

## Database Import

Create a MySQL database and user in cPanel, grant the user permissions for the database, then import `database/schema.sql`.

```bash
mysql -u your_user -p your_database < database/schema.sql
```

In phpMyAdmin, choose the database, open the Import tab, and upload `database/schema.sql`.

The current schema includes:

- `contact_messages`
- `audit_logs`
- `rate_limits`
- `users`
- `admins`
- `plans`
- `orders`
- `licenses`
- `license_activations`
- `pilot_review_requests`

Raw license keys and raw device fingerprints are not stored. The schema stores `license_key_hash` and `device_fingerprint_hash`.

For an existing Phase 2 database, import this after the original schema:

```text
database/phase3_schema.sql
```

## Plan Seed Import

After importing the schema, import:

```text
database/seed_phase2_plans.sql
```

In phpMyAdmin, choose the same database, open the Import tab, and upload `database/seed_phase2_plans.sql`.

This seeds safe placeholders for:

- `pilot_review`
- `starter`
- `professional`
- `enterprise`

## Admin Seed

Run the admin seed only from PHP CLI. Do not place `scripts/` under `public/`.

Windows command prompt example:

```bat
set SEED_ADMIN_EMAIL=admin@example.com
set SEED_ADMIN_PASSWORD=ChangeThisPassword123!
set SEED_ADMIN_NAME=SentinelHunter Admin
F:\php82_cli\php.exe scripts\seed_admin.php
```

To rotate the password for an existing admin:

```bat
F:\php82_cli\php.exe scripts\seed_admin.php --update-password
```

The seed script validates email, requires a password of at least 12 characters, hashes the password, and never prints the password.

## Customer Auth

Phase 3 adds customer-only pages:

- `public/register.php`
- `public/login.php`
- `public/logout.php`
- `public/dashboard.php`

Registration stores only `password_hash`. Login uses `password_verify`, regenerates the session ID, updates `last_login_at`, and stores only `user_id`, `user_email`, and `user_name` in the session.

## Pilot Review Intake

`public/pilot-review.php` stores authorized pilot review requests in `pilot_review_requests`. If the `pilot_review` plan exists, it also creates a related `orders` row with `manual_review` status. The website does not run scans, contact the target, or start payment checkout.

## Admin Management

Phase 4A adds admin-only authentication and the dashboard shell:

- `public/admin/login.php`
- `public/admin/logout.php`
- `public/admin/index.php`

Admin auth uses the existing `admins` table. Admin sessions use separate `admin_id`, `admin_email`, `admin_name`, and `admin_role` session keys. Customer session keys are not reused for admin access.

Phase 4B-1 adds:

- `public/admin/plans.php` and `public/admin/plan_edit.php` for plan create/edit/activate/deactivate.
- `public/admin/customers.php` and `public/admin/customer_view.php` for read-only customer visibility.
- `public/admin/orders.php` and `public/admin/order_view.php` for read-only order visibility plus manual status/note updates.
- `public/admin/pilot-requests.php` and `public/admin/pilot-request-view.php` for read-only pilot intake visibility plus manual status updates.
- `public/admin/messages.php` and `public/admin/message_view.php` for read-only contact/support message visibility.
- `public/admin/audit-logs.php` and `public/admin/audit-log-view.php` for read-only audit log visibility.

Phase 4B-2 adds:

- `public/admin/licenses.php` for admin-only license listing and filtering.
- `public/admin/license_create.php` for admin-only license generation.
- `public/admin/license_view.php` for license metadata, status, expiration, device limit, and activation list management.
- `public/admin/license_activation_view.php` for device activation reset/deactivation.

License management stores `license_key_hash` and `license_key_prefix` only. The raw generated license key is displayed once immediately after creation and is not stored in the database. Public license activation, verification, and deactivation API endpoints are intentionally not included in Phase 4B-2.

Phase 5 adds machine JSON endpoints:

- `POST /api/license/activate.php`
- `POST /api/license/verify.php`
- `POST /api/license/deactivate.php`

These endpoints accept JSON only, return JSON only, rate-limit requests, audit safe metadata, hash submitted license keys with `LICENSE_HASH_SECRET`, hash submitted device fingerprints with `DEVICE_HASH_SECRET`, and sign responses with `LICENSE_RESPONSE_SECRET`. CSRF is intentionally not used for these machine API endpoints.

## Phase 3 Smoke Test

After importing schema and plan seed SQL:

```bat
F:\php82_cli\php.exe scripts\phase3_smoke_test.php
```

The smoke test is read-only and checks required Phase 3 tables plus the active `pilot_review` plan.

## Phase 4A Smoke Test

After seeding at least one active admin:

```bat
F:\php82_cli\php.exe scripts\phase4a_smoke_test.php
```

The smoke test is read-only and checks required admin dashboard tables, admin helper loading, and that at least one active admin exists.

## Phase 4B-1 Smoke Test

After seeding at least one active admin:

```bat
F:\php82_cli\php.exe scripts\phase4b1_smoke_test.php
```

The smoke test checks required admin management tables plus helper loading. It also exercises plan create/update/status behavior inside a rollback transaction, so no test plan is persisted.

## Phase 4B-2 Smoke Test

After setting `LICENSE_HASH_SECRET` for production or using the local development fallback:

```bat
F:\php82_cli\php.exe scripts\phase4b2_smoke_test.php
```

The smoke test checks license helper loading, key generation/hash behavior, and rollback-only license create/update/device reset behavior. It does not print raw generated license keys.

## Phase 5 Smoke Test

After setting production secrets or using the local development fallback:

```bat
F:\php82_cli\php.exe scripts\phase5_smoke_test.php
```

The smoke test checks required API tables, helper loading, secret availability, license hash lookup behavior, device hashing, activation/verify/deactivate rules, one-device enforcement, and response signing. It rolls back temporary license data and does not print raw license keys, device fingerprints, or secrets.

## Phase 5.5 Security Check

Run:

```bat
F:\php82_cli\php.exe scripts\phase55_security_check.php
```

The check verifies required files, helper loading, secret configuration behavior, private path protection references, security header configuration, critical database tables, active admin and plan records, license hashing, and response signing. It does not print secrets, password hashes, raw license keys, or raw device fingerprints.

The deployment checklist is in:

```text
docs/deployment_checklist.md
```

## CMS-1 Website Editor

CMS-1 adds a small raw PHP + MySQL editor inside the existing admin panel. It edits page records, section records, button copy, JSON-backed cards/lists, theme setting records, and image media records.

For an existing database, import:

```bat
F:\Xampp\mysql\bin\mysql.exe -u your_user -p your_database < database\phase_cms1_schema.sql
```

Then seed the default SentinelHunter page content:

```bat
F:\php82_cli\php.exe scripts\cms1_seed_content.php
F:\php82_cli\php.exe scripts\cms1_smoke_test.php
```

The seed script preserves manual edits by default. Use `--update` only when you intentionally want to refresh seed-owned defaults.

Admin URLs:

```text
/admin/site-editor.php
/admin/site-editor-page.php?page=home
/admin/site-editor-section.php?id=<section_id>
/admin/media.php
/admin/media_upload.php
```

Media uploads are admin-only and limited to JPG, JPEG, PNG, and WebP images up to 5MB. Uploaded files are stored as random filenames under `public/uploads/`, and `public/uploads/.htaccess` disables directory indexes and blocks script execution. See `docs/site_editor.md` for details.

## CMS-2 Site Builder

CMS-2 adds an admin-only visual builder foundation:

```text
/admin/site-builder.php?page=home
```

It supports drag/drop ordering, add section from templates, duplicate section, enable/disable section, structured block editing, media picker selection, and public page preview links. It still uses the CMS-1 tables and stores structured block content in `site_sections.content_json`; no framework or new database tables are required.

Run:

```bat
F:\php82_cli\php.exe scripts\cms2_smoke_test.php
```

See `docs/site_builder.md`.

## .env Setup

Use `.env.example` as the template:

```text
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example
APP_FORCE_HTTPS=true
LICENSE_HASH_SECRET=change_me_to_random_64_hex_chars
LICENSE_RESPONSE_SECRET=change_me_to_random_64_hex_chars
DEVICE_HASH_SECRET=change_me_to_random_64_hex_chars

DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=cpanel_database
DB_USERNAME=cpanel_user
DB_PASSWORD=use-a-strong-secret
```

Do not commit `.env`. Do not hardcode database passwords, license hash secrets, response signing secrets, device hash secrets, or other secrets in PHP files. In local development, license API helpers can use local fallbacks when `APP_ENV` is not `production`; production requires all three license API secrets.

## Security Notes

- Sessions use strict mode, HTTP-only cookies, secure cookies when HTTPS is active or forced, and periodic session ID regeneration.
- PDO uses exceptions, associative fetch mode, and disabled emulated prepares.
- Public forms use CSRF tokens, validation, audit logging, and rate-limit checks.
- Admin seed passwords are stored only as password hashes.
- Admin login uses CSRF, rate limiting, `password_verify`, and isolated admin session keys.
- Admin management pages require the admin guard and use CSRF for state-changing plan, order, and pilot request actions.
- Admin state-changing actions write audit log events.
- License records store only `license_key_hash` and a short `license_key_prefix`, not raw license keys.
- License hashes use HMAC-SHA256 with `LICENSE_HASH_SECRET`.
- License API responses are signed with HMAC-SHA256 using `LICENSE_RESPONSE_SECRET`.
- Device activation records store only `device_fingerprint_hash`, not raw hardware IDs; admin views display masked/truncated hashes.
- License API requests are POST-only JSON and are rate-limited by IP plus license prefix where possible.
- Output should be escaped with `e()`.
- Security headers include CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, Referrer Policy, Permissions Policy, and conditional HSTS.
- Production error handling logs details server-side and shows generic messages to users.

## Phase Boundary

This phase does not include EXE/CLI integration, scanner runtime enforcement, payment integration, checkout, GUI integration, or visual editing. Those belong in later phases.
"# SentinelHunterWebPlugin" 
