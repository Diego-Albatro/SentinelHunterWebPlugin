# SentinelHunter CMS Release Checklist

Use this checklist before uploading a release package to cPanel.

## Local QA

- [ ] `scripts/cms1_smoke_test.php` passes.
- [ ] `scripts/cms2_smoke_test.php` passes.
- [ ] `scripts/cms3_smoke_test.php` passes.
- [ ] `scripts/cms4_smoke_test.php` passes.
- [ ] `scripts/cms5_smoke_test.php` passes.
- [ ] `scripts/cms6_smoke_test.php` passes.
- [ ] `scripts/cms7_smoke_test.php` passes.
- [ ] `scripts/cms8_final_qa.php` passes.
- [ ] PHP lint passes for changed scripts.
- [ ] `git diff --check` passes.

## Package Checks

- [ ] Run `scripts/build_deploy_package.php`.
- [ ] Confirm package does not include `.env`.
- [ ] Confirm package does not include `.git/`.
- [ ] Confirm package includes `public/uploads/.htaccess`.
- [ ] Confirm package includes `public/assets/css/style.css`.
- [ ] Confirm package includes `public/assets/js/app.js`.
- [ ] Confirm package includes `app/license_api.php`.
- [ ] Confirm package includes license API endpoints.
- [ ] Review `DEPLOY_MANIFEST.json`.

## Upload Checks

- [ ] Back up production files.
- [ ] Back up production database.
- [ ] Upload package files.
- [ ] Confirm document root points to `public/`.
- [ ] Confirm `.env` is created manually on the server.
- [ ] Confirm local `.env` was not uploaded.
- [ ] Confirm file permissions are folders `755`, files `644`.

## Migration Checks

- [ ] Run required database migrations in `docs/migration_order.md`.
- [ ] Run `scripts/cms1_seed_content.php` when CMS pages need initial content.
- [ ] Confirm at least one active admin exists.
- [ ] Confirm plans are seeded.

## Functional Checks

- [ ] Public pages load.
- [ ] Contact form works.
- [ ] Pilot intake works.
- [ ] Customer login/register/dashboard works.
- [ ] Admin login works.
- [ ] Site Builder loads.
- [ ] Theme Builder loads.
- [ ] Revisions load.
- [ ] Media Manager loads.
- [ ] Media upload rejects unsafe files.
- [ ] License API GET returns JSON `method_not_allowed`.
- [ ] License API activate/verify/deactivate POST checks still pass.
- [ ] Scanner license environment points to the production HTTPS portal after deployment.
