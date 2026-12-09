# Handoff for the next working session

Read this first, then IMPLEMENTATION_STATUS.md and PRODUCT_IMPLEMENTATION_ROADMAP.md.

## Where things are

* **Repo:** `C:\Users\stefan\Documents\atlas`, branch `main`. Remote `origin` = `github.com/trencito42/atlas`, with **the push URL disabled on purpose**. Push only when the owner explicitly asks.
* **Reference copies (do not develop there):** `Documents\echo` (original local copy plus the discovery docs), `Documents\echo-run` (patched runnable copy, port 8010), `Documents\echo-xodo` (clone of the deleted old repo). Backups are in `Documents\echo-backups\`.
* **Local services:** Docker container `echo-mysql` (MySQL 8, `127.0.0.1:3307`, local-only root password in `.env`). Databases `echo_dev` and `echo_test`. Dev server: `php -S 127.0.0.1:8020 -t public server-dev.php`, or the Browser pane config `atlas-local`.
* **Demo login (local only, from `DemoContentSeeder`):** `admin@example.com` and `member@example.com`, with the password from that seeder.

## Conventions learned the hard way

* Windows PowerShell 5.1: `Set-Content -Encoding utf8` writes a BOM, which breaks PHP namespaces. Use the Edit/Write tools or `[IO.File]::WriteAllText` with `UTF8Encoding($false)`. Check for `Ã`/`â€` mojibake after scripted edits. Some views use CRLF line endings.
* Never rename a migration that may have run in production; guard it and add a reconciling migration instead.
* Module migrations are DDL: tests that enable modules use `DatabaseMigrations` (not transactional `RefreshDatabase`), and they simulate the next request with `refreshApplication()` only.
* The route `/{keyword}` (URL shortener) swallows single-segment test URLs; use multi-segment paths in tests.
* Full test suite: about 8 minutes (`php vendor/bin/phpunit`). Run the platform tests alone with `php vendor/bin/phpunit tests/Unit tests/Feature/Platform`.

## Next steps, in order

Done since the last handoff: Laravel 13, settings hierarchy, Admin CP shell, themes, Playful Precision public layout, installer, licensing, updater (see IMPLEMENTATION_STATUS.md and ADR-012..017).

1. Split `AdminController` into per-area controllers with Form Requests (start with members, then forums); move remaining legacy lists to `TableQuery` + `x-acp.bulk-bar`. Any new admin route is Admin-only until listed in `AdminCapabilities` (docs/PERMISSIONS.md).
2. Restyle legacy admin pages to Admin CP components; replace the ~138 hard-coded hex colours in public views with tokens; skeleton and empty states.
3. Database review with upgrade-safe migrations only (`last_seen` throttling is done).
4. Extract `gaming.servers` and move `sb_*` attributes into the SourceBans module; continue extractions in roadmap order.
5. Theme Editor (visual token editor writing a validated `theme.json` to `themes/`).
6. Separate projects: licence server and customer portal; vendor release-feed tooling; marketing site (claims limited to IMPLEMENTATION_STATUS "Done").

Testing notes: the updater tests use a fake `UpdateEnvironment` and a temp root under `storage/framework/testing`; never point them at the real application root. `InstallerTest` drops all tables in `echo_test`, so do not run DB tests in parallel with the full suite.
## Owner actions pending (cannot be done by an agent)

* Rotate the credentials in SECURITY_REMEDIATION.md §1.
* Choose the final product name, domain and trademark (none were invented here).
* Decide whether and when to push to `trencito42/atlas`.
