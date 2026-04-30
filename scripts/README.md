# SentinelHunter Scripts

Scripts in this directory are command-line maintenance tools for local or controlled server use.

- Do not place this directory inside the public web root.
- The recommended cPanel document root remains `public/`.
- Run scripts with PHP CLI only.
- Do not commit real credentials or passwords.

## Admin Seed

Use `scripts/seed_admin.php` to create the first admin row after importing `database/schema.sql`.

The script requires:

- `SEED_ADMIN_EMAIL`
- `SEED_ADMIN_PASSWORD`
- `SEED_ADMIN_NAME`

It refuses non-CLI execution and never prints or stores the raw password.
