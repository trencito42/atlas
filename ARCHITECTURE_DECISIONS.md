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
