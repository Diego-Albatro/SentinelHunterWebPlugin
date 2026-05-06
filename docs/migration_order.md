# SentinelHunter Migration Order

## Fresh Install

1. Import `database/schema.sql`.
2. Import `database/seed_phase2_plans.sql`.
3. Create the first admin with `scripts/seed_admin.php`.
4. Run phase smoke tests for the installed feature set.
5. Run CMS smoke tests through `scripts/cms8_final_qa.php`.

## Existing Install

Back up the database before importing any migration.

Run only migrations that have not already been applied:

1. `database/phase3_schema.sql` if customer dashboard/pilot tables are missing.
2. `database/phase_cms1_schema.sql`.
3. `database/phase_cms5_schema.sql`.
4. `database/phase_cms7_schema.sql`.
5. `scripts/cms1_seed_content.php`.
6. `scripts/cms1_smoke_test.php`.
7. `scripts/cms2_smoke_test.php`.
8. `scripts/cms3_smoke_test.php`.
9. `scripts/cms4_smoke_test.php`.
10. `scripts/cms5_smoke_test.php`.
11. `scripts/cms6_smoke_test.php`.
12. `scripts/cms7_smoke_test.php`.
13. `scripts/cms8_final_qa.php`.

## Notes

- Do not drop tables.
- Do not wipe data.
- Do not alter license/customer/order records manually.
- Keep `.env` server-local and outside the deployment package.
- If a migration has already run, its `CREATE TABLE IF NOT EXISTS` or idempotent ALTER logic should leave existing data intact.
