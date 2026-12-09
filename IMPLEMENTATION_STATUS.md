# Implementation status — 2026-12-09

Every "done" item names its evidence. Anything without evidence is listed as not done.

## Verified environment

* Windows 11 with PHP 8.4.28 (Herd), MySQL 8.0 in Docker (`echo-mysql`, port 3307, local only), Node and npm.
* Databases: `echo_dev` (manual testing) and `echo_test` (PHPUnit). No production database was touched.
* Git: branch `main`, remote `github.com/trencito42/atlas`. `main` was pushed once at the owner's request (2026-12-09); pushed again after the members split (2026-12-09). Push only when the owner asks, after a secret scan.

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
| Framework | Laravel 10 → 13.46, PHP 8.3+; `composer audit` clean | Full suite green after upgrade; `ViewsCompileTest` compiles every Blade view |
| Settings hierarchy | Community name, description, e-mail, logo, favicon, locale, theme, licence and update policy stored in the database | `BrandingController`, `CommunitySettings`; ADR-013 |
| Admin CP | Independent layout, bundle and tokens; sectioned navigation that follows permissions and enabled modules; Ctrl+K search; breadcrumbs; toasts; confirm dialogs; unsaved-changes guard; system health page; branding page | `AdminControlPanelTest`; browser check |
| Themes | Token-based themes (`playful-precision` default with light/dark, `midnight` = original look); validation, version compatibility, fallback, admin preview, activation; Admin CP never themed | `ThemeSystemTest`; `docs/THEMES.md`; browser check |
| Public front-end | Rebuilt layout in Playful Precision; CDNs removed (fonts, icons, Chart.js bundled); SPA router removed; toasts and confirm dialogs; skip link; reduced motion | Browser check (desktop and mobile), no console errors |
| Security | S25: maintenance page leaked the bypass secret — fixed; S26: third-party CDNs removed | `MaintenancePageTest`; `SECURITY_REMEDIATION.md` |
| Installer | Web installer and `platform:install`; `platform:create-admin`; no default accounts; refuses to run twice | `InstallerTest`; `docs/INSTALLATION.md` |
| Licensing | Ed25519-signed offline licences; separate use/updates/security/support/modules entitlements; expiry never disables anything; issuer tool kept out of distributions | `LicensingTest`; `docs/LICENSING.md`, `docs/RELEASE_POLICY.md` |
| Updater | Signed release feed, SHA-256 verified packages, path checks, file and database backup, maintenance mode, migrations, health check, history log, file restore; automatic security/patch policy; majors need typed confirmation; no automatic database rollback | `UpdaterTest`; `docs/UPDATES.md`; browser check of the page |
| Admin permissions | Per-area capabilities, deny by default (S27); immediate revocation (S28); permission matrix for all groups; "why can this member…" explanation with sources (group, personal, wildcard) | `AdminPermissionsTest`; `docs/PERMISSIONS.md`; browser check |
| Admin lists | `TableQuery` (allow-listed search, filters, sort) and bulk-action bar; Members (verify, unverify, ban, unban) and Groups (legend) use it; empty states | `AdminTablesTest`; browser check |
| Admin CP members | Members area moved out of `AdminController` into `Admin\MemberController`, `MemberRoleController`, `MemberModerationController`, `MemberXpController` with Form Requests and `App\Services\Members` services; same route names; self-demotion refused before any write; audit entries; literal search wildcards (S30, ADR-020) | `MemberAdminTest` (11 tests, also run against the old code first); `AdminTablesTest`, `AdminPermissionsTest`; browser check of list, editor and role changes |
| Performance | `last_seen` written at most once a minute per member instead of on every request | `LastSeenTest` |

Test suite: 134 tests, 566 assertions, all passing in one full run on 2026-12-09 (about 8 minutes on this machine). Pint and PHPStan (Larastan) clean.

## Not done (do not claim these)

* **Extractions:** only `gaming.sourcebans`. Servers, stats, RCON, Steam, gamification, social, monetization and XenForo import are still core code and are always active.
* **Licence server and customer portal:** not built (separate projects). Licences are issued with `tools/licence-issuer`; no online activation or revocation.
* **Updater:** never run against a real release package or a real update server; no vendor release feed exists yet.
* **Theme Editor and legacy pages:** no visual token editor yet; many legacy public pages are only token-mapped (about 138 hard-coded hex colours remain in views), not redesigned. Legacy admin pages render in the new Admin CP shell but keep their old markup.
* **Admin CP gaps:** members are split out (ADR-020), but forums, topics, posts, servers, settings and the dashboard are still in `AdminController` (about 26 KB, Admin-only) without Form Requests. Other legacy lists do not use `TableQuery` yet. Staff with `access_admin_panel` cannot use the Admin dashboard (it is Admin-only, as before).
* **Payments:** PayPal IPN is hardened but still legacy IPN and untested against the PayPal sandbox. Do not enable live payments.
* **Pterodactyl:** experimental code, not an integration.
* **Content:** `public/images/elitegames-social-card.jpg` is referenced but not shipped; the game weapon images may be third-party art; privacy, rules and help pages contain the legacy community's text.
* **Marketing site and customer portal:** not started.
