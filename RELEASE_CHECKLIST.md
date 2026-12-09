# Release checklist

No public release (or sale) until every gate below is checked with evidence.

## Security
- [ ] Credentials listed in SECURITY_REMEDIATION.md §1 rotated by the owner
- [x] Framework on a security-supported Laravel release; PHP ≥ 8.3 — Laravel 13.46 (ADR-012)
- [ ] `composer audit` and `npm audit --omit=dev` clean, or each finding documented as not applicable — composer: clean; npm: not yet reviewed
- [ ] BBCode and every `{!! !!}` output audited for XSS
- [ ] `APP_DEBUG=false`, no debug or test routes (`RouteSmokeTest` + `route:list` review)
- [ ] Licence server private key **not** in the distribution (scan the build archive) — source tree scanned by `LicensingTest::test_no_signing_key_material_is_shipped`; `/tools` export-ignored; build archive not built yet
- [ ] Build archive scanned for `.env`, `*.sql`, `*.key`, logs and uploads

## Install and upgrade
- [ ] Fresh install on a clean server via the installer (CLI and web) — web flow tested on an empty test database (`InstallerTest`); a real clean server not tried yet
- [ ] Upgrade from a legacy Echo database on a **copy** with a backup taken; extracted modules adopted as enabled
- [ ] `php artisan module refresh` documented for multi-node deployments
- [x] No default admin password; first admin created by the operator — `DatabaseSeeder` creates no accounts; installer and `platform:create-admin` prompt for the password

## Admin CP and themes
- [x] Admin CP never loads public theme assets — `AdminControlPanelTest`, `ThemeSystemTest::test_admin_cp_is_never_themed`
- [x] Broken or incompatible theme falls back to the default — `ThemeSystemTest`
- [x] Maintenance page contains no bypass secret or user data — `MaintenancePageTest`
- [ ] Legacy admin pages restyled to Admin CP components (they render in the new shell but keep legacy classes)

## Modules
- [ ] Each paid module: enable, disable and uninstall tested with data preserved; purge tested on a copy
- [ ] Core works with **all** optional modules disabled (smoke tests in "core-only" mode)
- [ ] Architecture test green (no `Modules\` references in core)

## Licensing and updates
- [x] Signed licence verification works offline; the public site stays up when the licence server is unreachable — `LicensingTest` (no network involved; expiry keeps everything running)
- [x] Update packages signed and verified before applying — `UpdaterTest` (signed feed, SHA-256, path checks)
- [ ] Updater exercised against a real release package built with `git archive` on a staging copy

## Legal and content
- [ ] No third-party trademarks or brands in default content (LastCS and EliteGames texts replaced)
- [ ] Bundled fonts, icons and images have redistributable licences (list them in `THIRD_PARTY_NOTICES`)
- [ ] Privacy policy and terms templates are clearly the customer's to edit
- [ ] Marketing claims only describe shipped, tested features (no invented testimonials or integrations; Pterodactyl not advertised)

## Payments
- [ ] Payment flows tested in provider sandboxes only; live mode requires merchant-configured credentials
