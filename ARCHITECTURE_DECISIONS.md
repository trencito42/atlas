# Architecture decision records

Short records of decisions taken while turning the legacy Echo code into Atlas. Each one is open to revision; superseding a record means adding a new one.

### ADR-001 — New repository, history starts after the security clean-up (2026-12-09)
**Context:** the legacy code contained live credentials. The old GitHub repo was deleted by its owner, and the new repo `trencito42/atlas` was created.
**Decision:** import the code as one cleaned initial commit. Do not carry the old history.
**Consequence:** no secrets in this history. The old history survives only in local backups (`Documents\echo-backups\*.bundle`). The listed credentials must still be rotated (SECURITY_REMEDIATION.md §1).

### ADR-002 — Stay on Laravel 10 for the first modularization step
**Context:** Laravel 10 is out of security support, and an upgrade touches every layer.
**Decision:** build the module kernel and the characterization tests first, then upgrade the framework as a separate change guarded by those tests.
**Consequence:** the framework upgrade is the top-priority follow-up (RELEASE_CHECKLIST gate).

### ADR-003 — Modules are in-repo PHP packages, loaded only when enabled
**Decision:** `modules/<Name>` with `module.json`, PSR-4 `Modules\`, a provider extending `ModuleServiceProvider`. Disabled modules' code is never registered.
**Rejected:** (a) feature flags inside core code (keeps everything coupled and shipped); (b) Composer packages per module now (premature; distribution can come later).
**Consequence:** a module can be removed from a customer build by deleting its folder. Licensing can gate enabling.

### ADR-004 — Compiled module cache instead of a DB query per request
**Decision:** `bootstrap/cache/modules.php`, rewritten atomically after each lifecycle change and rebuilt from `platform_modules` when missing.
**Consequence:** a multi-server deployment must run `php artisan module refresh` on each node after a change (same as `config:cache`). This is documented in the release checklist.

### ADR-005 — Core talks to modules only through ExtensionRegistry and events
**Decision:** named data contributions, view slots, navigation and domain events. No `Modules\` references in core, enforced by a test.
**Consequence:** each extraction adds a few explicit extension points. A failing contributor is reported and skipped, so it cannot break a core page.

### ADR-006 — Disabling never deletes data; purging is explicit, scoped and CLI-only
**Decision:** disable and uninstall keep schema and data. Purge drops only manifest-declared tables and columns, after confirmation, and is not offered in the web UI.
**Rationale:** the requirement "do not delete customer data when disabling modules"; database rollbacks are not assumed safe.

### ADR-007 — Moved migrations keep their file names
**Decision:** a migration that moves into a module keeps its exact name. Old installs see it as already run.
**Consequence:** module migrations must be idempotent, because they may run on fresh installs and on databases with partial legacy schema.

### ADR-008 — Legacy installs adopt extracted modules as enabled
**Decision:** a core migration detects legacy schema and records the module as enabled.
**Consequence:** upgrading never silently removes a feature a community was using.

### ADR-009 — Licensing hook now, enforcement later
**Decision:** the `Entitlements` interface is consulted on enable; the default allows everything. Signed licences (Ed25519, offline verification, separate licence server) come in the licensing phase. The old per-request remote licence check was removed.
**Consequence:** today's builds have no licence enforcement. This must not be marketed otherwise.

### ADR-010 — Product identity is configuration
**Decision:** `config/product.php` holds the platform name (Atlas, by Blipmade Ltd.) and the community name (`APP_NAME`). Views no longer hard-code LastCS or EliteGames.
**Consequence:** rebranding the product is a config change. Remaining hard-coded images (`elitegames-social-card.jpg`) are listed in the status document.

### ADR-011 — Tests run against MySQL, never the dev database
**Decision:** `phpunit.xml` forces `DB_DATABASE=echo_test`. `TestCase` refuses any database not ending in `_test`. The module cache for tests lives in `storage/framework/testing`.
**Reason:** many migrations use MySQL-specific features, and SQLite gives false confidence.

### ADR-012 — Upgrade to Laravel 13 before building new product areas (supersedes ADR-002)
**Context:** Laravel 10 was out of security support and `composer audit` reported 89 advisories in 18 packages.
**Decision:** upgrade 10 → 13 in one step, guarded by the characterization tests, before the Admin CP, theme, installer, licensing and updater work.
**Consequence:** PHP 8.3+ is required. Carbon 3 (signed `diffIn*`) and the new `@context` Blade directive needed fixes; a test now compiles every Blade template.

### ADR-013 — Configuration hierarchy: .env, app config, database
**Decision:** `.env` holds secrets and infrastructure; `config/` holds vendor/platform defaults; customer choices (name, logo, favicon, language, theme, licence, update policy) live in the `settings` table behind `SettingsRepository`/`CommunitySettings` and are applied to config at boot.
**Consequence:** a customer never edits files to rebrand; existing `config('product.community.*')` call sites keep working.

### ADR-014 — The Admin CP is a separate product surface
**Decision:** own layout, Vite bundle (`resources/admin`), Tailwind config and `--acp-*` tokens (dark ink with a lime accent). It never loads the public bundle or theme tokens; navigation mirrors route middleware and module state.
**Consequence:** a broken or hostile community theme cannot lock administrators out or restyle admin screens. Legacy admin pages render inside the new shell; they still use legacy utility classes and are restyled incrementally.

### ADR-015 — Themes are data, not code
**Decision:** a theme is a `theme.json` of validated colour tokens (RGB triplets), radius and a bundled font, per light/dark variant. No Blade, PHP, JS or custom CSS. Legacy palette utilities (`zinc`, `orange`, `white`) are aliased to tokens so existing templates follow the theme without rewrites; new templates use semantic tokens.
**Rejected:** template overrides (would execute customer-supplied PHP).
**Consequence:** safe preview, activation, compatibility checks and automatic fallback to the default theme. The original look survives as the bundled `midnight` theme.

### ADR-016 — Licences: signed, offline, entitlement-based, never a kill switch (supersedes ADR-009)
**Decision:** Ed25519 (libsodium) signed licence files with `key_id`; separate use/updates/security/support/modules entitlements; checked only when enabling a licensed module and when choosing which releases to install. Only public keys ship; the issuer lives in `/tools` (export-ignored) and refuses keys inside the repository.
**Consequence:** expiry or removal never disables a running feature. This is a licence check, not DRM.

### ADR-017 — Updates: signed feed, verified packages, no automatic database rollback
**Decision:** the release feed is signed with the licence key ring and carries each package's SHA-256; packages are staged and path-checked before a backup, maintenance mode, copy, migrate and health check. Failures before files change are no-ops; copy failures restore files; post-migration failures stay in maintenance for a person to decide.
**Rejected:** automatic database rollback (migrations may transform data; reversing them is not reliably safe).
**Consequence:** minor and major releases always need an admin; patch/security can be auto-applied when the admin opts in.

### ADR-018 — Admin CP access is deny-by-default per area
**Context:** `admin.access` was a single gate for the whole Admin CP, so delegating any admin area meant delegating all of it (S27).
**Decision:** `AdminCapabilities` maps route names to the group permission staff need; administrators pass everything, and routes not in the map are Admin-only. The middleware, the navigation and the "Admin CP" link all use the same map. Only administrators can change the Administrator group; staff can grant only permissions they hold.
**Consequence:** a new admin page is safe by default and must be listed explicitly to be delegated. Staff who used to reach every area behind `admin.access` now reach only the areas their permissions allow.

### ADR-019 — Admin lists share one query helper
**Decision:** `TableQuery` (search, allow-listed filters, allow-listed sort and direction, query-string pagination) on the server and the `x-acp.bulk-bar` component with the `acpBulk` Alpine data on the client. Bulk actions post `ids[]` + `action` to a Form Request-validated endpoint that runs the same service code as single actions.
**Consequence:** used by Members and Groups; other legacy lists move over as they are restyled.

### ADR-020 — Admin areas get their own controllers, Form Requests and services
**Context:** `AdminController` (44 KB) mixed members, roles, forums, servers and settings; the role/primary-group sync was copied three times and could save half a form.
**Decision:** split per area under `App\Http\Controllers\Admin`, keeping every route name and URL. Members went first: `MemberController` (list, search, editor, title, personal permissions, delete), `MemberRoleController` (assign, remove, Admin toggle), `MemberModerationController` (ban, unban, verification, bulk) and `MemberXpController`. Validation lives in Form Requests; logic shared by single, bulk and editor actions lives in `App\Services\Members` (`MemberRoles`, `MemberAccounts`, `MemberModeration`). Each controller stays Admin-only (`role:Admin`) until it is deliberately listed in `AdminCapabilities` (ADR-018). Endpoints answer JSON when the client asks for it (`expectsJson()`), otherwise they redirect back as before. Every member change is written to the admin audit log.
**Consequence:** a characterization test (`MemberAdminTest`) is written before each move and run against the old code first; deliberate behaviour changes are listed in SECURITY_REMEDIATION.md. Forums, topics, posts, servers and settings follow the same pattern.
