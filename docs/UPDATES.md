# Updates

Policy (what you are entitled to, release types): [RELEASE_POLICY.md](RELEASE_POLICY.md).

## How an update runs

| Step | What happens | If it fails |
|---|---|---|
| 1. Feed | The release list is fetched from `UPDATES_FEED_URL` and its Ed25519 signature is checked against the vendor public keys | Nothing is offered |
| 2. Eligibility | Newer version? PHP version? Minimum "from" version? Licence covers the release date (updates or security window)? Major releases need the version typed in | Not installable; the reasons are shown |
| 3. Download | Over HTTPS, with the licence document as authorisation | Nothing changes |
| 4. Verify | Size and SHA-256 must match the **signed** feed | Nothing changes |
| 5. Stage | ZIP extracted to `storage/app/updates/<version>/staging`; paths with `..`, absolute paths, symlinks and protected paths (`.env`, `storage/`, `bootstrap/cache/`, `public/storage`, `themes/`) are rejected; `atlas-release.json` must match the version | Nothing changes |
| 6. Back up | Every file that will be replaced or deleted is copied to `storage/app/updates/backups/<time>-<from>/files`; the database is dumped with `mysqldump` if available | Without `mysqldump`, the admin must confirm their own database backup, or nothing changes |
| 7. Apply | Maintenance mode on, files copied, listed files deleted | Previous files are restored automatically and the site comes back up |
| 8. Migrate | Caches cleared, `migrate --force` | Site **stays in maintenance**; failure recorded with recovery steps |
| 9. Health | System health checks must report no errors | Site **stays in maintenance**; failure recorded with recovery steps |
| 10. Live | Maintenance off, history entry marked completed, old backups pruned (last 3 kept, failed ones kept) | |

Every step is written to the update history (Admin → System → Updates, table
`platform_updates`) and to the application log (`platform.update.*`).

## Recovery and rollback

- **Files**: *Restore files* (Admin → Updates → History) or `php artisan platform:update --restore=<id>`
  puts back the files from before the update.
- **Database**: never rolled back automatically. Migrations can change or move data, so
  reversing them is not reliably safe. If a migration changed data and you need the old
  version, restore the database from the backup taken in step 6 (`database.sql` in the
  backup folder) or from your own backup. Anything written after the backup is lost.

## Automatic updates

Admin → System → Updates → *Automatic updates*:

| Mode | Installs automatically |
|---|---|
| Never (default) | Nothing |
| Security fixes | Patch releases marked as security releases |
| Security and patch releases | All patch releases |

Minor and major releases always need an administrator. The scheduler runs
`platform:update --auto` once a day; it installs the oldest eligible release first.

## Command line

```bash
php artisan platform:update --check      # what is available and why/why not installable
php artisan platform:update 1.4.3        # install (asks first; major releases ask for the version)
php artisan platform:update --restore=12 # put back files from before update #12
```

## Release package format (vendor)

A ZIP whose root mirrors the application root, plus `atlas-release.json`:

```json
{ "version": "1.4.3", "delete": ["app/Legacy/Removed.php"] }
```

Build packages from a clean checkout with `git archive` (which honours `export-ignore`,
so `/tools`, `/tests` and the vendor's discovery notes are left out), then add
`vendor/` from `composer install --no-dev` and `public/build` from `npm run build`.
Publish the SHA-256 and size in the signed feed.
