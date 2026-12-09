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
* Full test suite: about 7 minutes (`php vendor/bin/phpunit`). Run the platform tests alone with `php vendor/bin/phpunit tests/Unit tests/Feature/Platform`.

## Next steps, in order

1. Laravel upgrade (separate change, smoke tests as guard), then `composer audit`.
2. Extract `gaming.servers` and move `sb_*` attributes from `App\Models\Server` into the SourceBans module (the model can expose an extension hook, or the module can use `Server::resolveRelationUsing` plus a cast registry).
3. Installer engine (`platform:install`, `platform:create-admin`), then the web wizard.
4. Continue the extractions in the roadmap order.

## Owner actions pending (cannot be done by an agent)

* Rotate the credentials in SECURITY_REMEDIATION.md §1.
* Choose the final product name, domain and trademark (none were invented here).
* Decide whether and when to push to `trencito42/atlas`.
