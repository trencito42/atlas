# Implementation status — 2026-12-09

Every "done" item names its evidence. Anything without evidence is listed as not done.

## Verified environment

* Windows 11 with PHP 8.4.28 (Herd), MySQL 8.0 in Docker (`echo-mysql`, port 3307, local only), Node and npm.
* Databases: `echo_dev` (manual testing) and `echo_test` (PHPUnit). No production database was touched.
* Git: local repo, branch `main`, push URL disabled. Nothing has been pushed.

## Done

| Area | What | Evidence |
|---|---|---|
| Phase 0 | Backups of the legacy local copy (zip) and all branches of the old repo (git bundle) in `Documents\echo-backups\` | Files present |
| Phase 0 | New repository, clean history, no secrets | `git grep` for the old secret values finds nothing |
| Security | 20 issues fixed (S1–S20) | `SECURITY_REMEDIATION.md`; `tests/Feature/Security/SecurityRegressionTest.php` |
| Fresh install | 115 migrations and the seeders run on an empty MySQL 8 database | `php artisan migrate:fresh --seed` on `echo_dev` |
| Broken pages | `/dashboard`, `/admin/notifications` (site_notifications), `/admin/attachments` (4 views), `/admin/mail-logs` (layout), `/chat/rooms`, `/subscriptions/cancelled` | `RouteSmokeTest`: every parameterless GET route as guest, member and admin, with no 5xx |
| Branding | Community name and support e-mail from config; platform "Atlas by Blipmade Ltd." | `config/product.php`; views compile (`view:cache`) |
| Licensed assets | Font Awesome Pro and BR Shape replaced by Font Awesome Free and Manrope, bundled locally | `npm run build`; no `kit-pro`/`yumly` references |
| Frontend robustness | Pages without Pusher configured no longer break Alpine (menus stuck open) | Checked in the browser on localhost:8020 |
| Module kernel | Manifest, repository, registry with compiled cache, manager, extension registry, middleware, CLI | `tests/Feature/Platform/ModuleManagerTest.php` (9 tests) |
| First module | `gaming.sourcebans` extracted; data kept through disable and uninstall; scoped purge; reinstall; legacy adoption | `tests/Feature/Platform/SourceBansModuleTest.php`; manual enable and disable in the browser |
| Boundaries | Core has no `Modules\` references; each module provider follows PSR-4 | `tests/Unit/ArchitectureTest.php` |
| Admin UI | `/admin/modules`: list, enable, disable, uninstall; admin-only; audited | Browser check, `SecurityRegressionTest::test_only_admins_can_change_modules` |

Test suite: 51 tests, all passing, about 7 minutes on this machine.

## Not done (do not claim these)

* **Framework:** Laravel 10 is unsupported; `composer audit` still reports many advisories.
* **Extractions:** only `gaming.sourcebans`. Servers, stats, RCON, Steam, gamification, social, monetization and XenForo import are still core code and are always active.
* **Licensing:** none. `AllowAllEntitlements` is in place, so every module can be enabled. No licence server.
* **Installer and updater:** none. Installation is manual (`.env`, `migrate --seed`), and there is no admin-creation command yet.
* **Themes and Theme Editor:** none. The UI is still the hard-coded dark theme.
* **Payments:** PayPal IPN is hardened but still legacy IPN and untested against the PayPal sandbox. Do not enable live payments.
* **Pterodactyl:** experimental code, not an integration.
* **Content:** `public/images/elitegames-social-card.jpg` is referenced but not shipped; the game weapon images may be third-party art; privacy, rules and help pages contain the legacy community's text.
* **Marketing site and customer portal:** not started.
* **Mail-log admin pages** use a light theme that clashes with the dark layout. Cosmetic.
