# Security remediation log — Atlas

Product codename **Atlas** (Blipmade Ltd.). This log covers the security pass made while importing the legacy "Echo" codebase into this repository on 2026-12-09.

The repository history starts **after** this clean-up. None of the secrets below were ever committed here. They do still exist in older copies of the code (see "Where the old secrets still live").

## 1. Credentials that must be rotated (owner action required)

These values were hard-coded in the legacy source. Treat every one of them as **compromised**: they were in a Git repository, in sale bundles and on several disks. Rotating them is an action only the account owner can take; the code no longer depends on any of them.

| # | Credential | Where it was | Action for the owner |
|---|---|---|---|
| R1 | MySQL user and password for the external **Plan analytics** database | `config/database.php` (`plan` connection) and `config/plan.php` defaults | Change the password or drop the user on that MySQL server. Restrict remote access to known IPs. |
| R2 | **Cloudflare Turnstile secret key** | `SteamController`, `LoginRequest`, `RegisteredUserController` | Rotate the secret in the Cloudflare dashboard (Turnstile → widget → Rotate secret). Put the new key in `.env` as `TURNSTILE_SECRET`. |
| R3 | Turnstile **site key** (public, low risk) | `auth/register.blade.php` default | No rotation needed; it now comes from `TURNSTILE_SITEKEY`. |
| R4 | Personal **PayPal receiver e-mail** (PII, not a secret) | `PayPalController`, checkout view, success view | Not a credential, but it was published in every copy. Set `PAYPAL_RECEIVER_EMAIL` per installation. |
| R5 | Anything in the legacy **license server** (`xodo-license-api/`, `public/api/`) | Web root of the app | Those folders were removed unread from this repo. If the server is deployed anywhere, check its config and DB credentials, rotate them, and take it offline (see §3). |
| R6 | `.env` files on the old servers and local copies | Not in Git | If a legacy deployment is still running, rotate `APP_KEY` (this invalidates sessions and encrypted values; re-enter encrypted server passwords afterwards), the DB password and the mail password. |

**Where the old secrets still live:** the local folders `Documents\echo`, `Documents\echo-run` and `Documents\echo-xodo`, the backups in `Documents\echo-backups\`, the copies under `D:\Downloads\dropbox\…` and `D:\Multiple files\home-projects-clean-backup\…`, and every sale bundle already sent to customers. The GitHub repo `trencito42/echo-xodo` was deleted by its owner, but forks and clones cannot be recalled.

## 2. Vulnerabilities fixed

| ID | Severity | Issue | Fix |
|---|---|---|---|
| S1 | Critical | Hard-coded DB credentials (R1) | Plan and XenForo connections read only from env; no defaults. Plan adapter is off by default. |
| S2 | Critical | Hard-coded Turnstile secret (R2) | One `App\Services\Security\TurnstileVerifier`; the key comes from config only. Two unused copies were deleted. |
| S3 | High | CAPTCHA bypass: registration accepted an empty token or the literal `dev-bypass` sent by the browser | If Turnstile is configured, a valid token is mandatory and there is no client-side bypass. If not configured, the widget is hidden and the check is skipped. |
| S4 | High | Unauthenticated debug and test routes (`routes/test.php` with `/test-email`, `/api/debug/auth` exposing the session id and CSRF token, `/test/users/search`, `/spa-test`, `/test/draft-system`, `/demo/context-menu`) | Removed. |
| S5 | High | `/license-status` showed the admin licence page to anyone | Removed together with the legacy licence system. |
| S6 | High | The licence middleware in the `web` group called a remote server on uncached requests (a site-wide availability and privacy risk) | Middleware, service, command, admin page and hourly schedule removed. They will be replaced by offline-verifiable signed licences (Phase 9). |
| S7 | High | A mock licence API with hard-coded keys was publicly routed under `/api/license/*` | Removed. |
| S8 | High | A licence server (`xodo-license-api/`, `public/api/`) was shipped inside the web root of every customer install | Removed from the product. The licence server will be a separate project. |
| S9 | High | PayPal IPN: hard-coded receiver, no amount/currency check, the full payload (payer PII) was logged, and no idempotency | Receiver from config; amount (in integer cents) and currency checked against the plan; one processing per `txn_id` (cache lock plus DB check in a transaction); only ids are logged; sandbox by default; returns 503 if not configured. |
| S10 | High | Stored XSS through group `css_prefix`/`css_suffix`, rendered unescaped for every username | Strict allow-list: only formatting tags (`span`, `b`, `strong`, `i`, `em`, `u`, `s`, `small`) with `class`/`style`, balanced, with no `url(`, `expression`, `javascript:`, `@import`, backslashes or entities. Otherwise it falls back to the plain colour. |
| S11 | Medium | Mass assignment: the admin attachment-permission update saved `$request->all()` onto the group | Only validated attachment fields are written. |
| S12 | Medium | XP farming: like/unlike cycles kept the XP because negative deltas were ignored | Negative deltas now reverse awards, with a floor of 0. Known limitation: a reversal uses the current multiplier. The XP ledger (gamification module) will fix this precisely. |
| S13 | Medium | The user-search closure logged every query and the user names found; its debug branch dumped users | Replaced by `Api\UserSearchController`: auth plus `throttle:60,1`, validated input, public fields only, no logging. |
| S14 | Medium | `/api/minecraft/lookup-uuid` is public, CSRF-exempt and calls an external API with no rate limit | `throttle:20,1`. |
| S15 | Low | Steam OpenID allowed-hosts list hard-coded third-party domains | Built from `APP_URL` plus optional `STEAM_ALLOWED_HOSTS`. |
| S16 | Low | Admin search `orWhere` was not grouped, so the type and approval filters were bypassed | Grouped. |
| S17 | Licensing | Font Awesome **Pro** loaded from someone else's kit, and the commercial **BR Shape** font loaded from a third-party domain | Replaced with Font Awesome Free 6 and Manrope (OFL), both bundled locally by Vite. |
| S18 | Hygiene | `.gitignore` ignored `*.md` and did not ignore `.env.*` variants | Rewritten; `.env.*` is ignored except `.env.example`. |
| S19 | Hygiene | Backup, test and debug files in the source and web root (`*.bak`, `*.backup`, `testss/`, test HTML pages, `.idea`, deployment scripts with hard-coded paths) | Removed. |
| S20 | Hygiene | Default seeder created `admin@example.com` / `password` in every environment | `DatabaseSeeder` creates no accounts. Demo accounts are in `DemoContentSeeder`, which refuses to run outside `local`/`testing`. |
| S21 | **Critical** stored XSS | `BbcodeService` passed raw HTML through. JBBCode does not escape text, so `<script>` in any post, PM, status, bio, group or server description ran for every reader. `[quote]` content was additionally decoded back to HTML. | Input is escaped before parsing; the quote decoding was removed; the output goes through an allow-list sanitizer (`symfony/html-sanitizer`). Excerpts use plain text (`BbcodeService::excerpt`) instead of truncating HTML. |
| S22 | High stored XSS | Auto-embedded image and video links put the user's URL into `onclick="window.open('…')"`. HTML entity decoding turned `&#039;` back into a quote, so a crafted URL ran JavaScript on click. `[url]`/`[img]` links were also rewritten into nested broken markup. | Embeds are plain `<a><img></a>` without inline JavaScript. Auto-linking only touches text outside tags, links and code. |
| S23 | High stored XSS | Chat messages and search results were inserted with `innerHTML` unescaped. The badge admin page did the same with user names (an admin-session takeover vector), and the server page did it with Plan and Minecraft player data. | Every interpolated value is escaped (`escapeHtml`/`esc`); inline handlers use JSON-encoded arguments; colours from external data are validated. |
| S24 | Medium | Registration accepted any username (up to 255 characters, including markup). Steam sign-up used the Steam display name verbatim and failed with a 500 on duplicates. | One rule set (`App\Support\Username`) for registration and the admin editor; Steam names are normalised and made unique. Passwords use `Password::min(8)`. |
| S25 | **Critical** | Maintenance mode leaked its own bypass secret. `php artisan down --render` renders the 503 page once, during the admin's request, and serves it to everyone; the page put the secret in `<meta name="maintenance-secret">` and baked in the admin's "emergency controls". Anyone could read the secret and open `/{secret}` to bypass maintenance. | 503 page and maintenance layout rewritten to contain no secret, user or session data. Admins use the bypass link shown in Admin CP. Regression test `tests/Feature/Security/MaintenancePageTest.php`. |
| S26 | Low (privacy) | Public pages loaded third-party resources on every view: Google Fonts, Material Icons, toastr from cdnjs, Tailwind's CDN runtime on the 503 page, Chart.js from jsDelivr and a GIF hot-linked from imgur in the navigation. Each one disclosed visitor IPs to third parties. | Fonts, icons, toasts and Chart.js are bundled by Vite. The only remaining third-party script is Cloudflare Turnstile, loaded only when the community configures it. |
| S27 | **High** | Privilege escalation inside the Admin CP. Routes guarded only by `admin.access` let any member whose group had `access_admin_panel` (for example a moderator group) use every area behind it: add themselves to the Administrator group (which assigns the Admin role), and, since the new Admin CP pages were added to the same route group, apply updates, change the licence, switch modules, themes and branding. | `EnsureAdminAccess` now asks `AdminCapabilities`: administrators pass; other staff need the permission mapped to the route, and unlisted routes are Admin-only (deny by default). Only administrators can change or join the Administrator group; staff can grant only permissions they hold. `Tests\Feature\Security\AdminPermissionsTest`. |
| S28 | Medium | Revoked permissions kept working for up to 15 minutes: `hasGroupPermission()` cached each member's permissions and nothing cleared the cache when a group, a membership or personal permissions changed. | The cache key carries a permissions generation, bumped by `Group` saves/deletes, the new `GroupMembership` pivot (join/leave) and changes to `user_permissions`. `AdminPermissionsTest::test_revoking_a_group_permission_applies_immediately`. |
| S29 | Medium | Stored XSS in the members list: the member name was interpolated into an `onclick` handler with HTML escaping only, which the browser decodes before running the script (`O'Brien');alert(1);//`). New names are restricted (S24), but existing and imported names are not. | `@js()` for every value in that handler. `AdminPermissionsTest::test_member_names_are_escaped_inside_inline_handlers`. |
| S30 | Low (Admin-only) | Members area integrity, found while splitting `AdminController` (ADR-020): (a) the member editor saved name, e-mail, password, XP and personal permissions *before* refusing an admin's self-demotion, so a refused save was half applied; (b) `admin.users.toggle-role` let an admin remove their own Admin role (possible lock-out) and left the primary group unsynced; (c) `admin.users.search` treated `%`/`_` as wildcards (`%%` listed members); (d) role, permission, delete and XP changes were not audited. | (a) self-demotion is refused before anything is written, and the save runs in one transaction; (b) the toggle refuses the acting admin and syncs the group through `MemberRoles`; (c) wildcards are literal; (d) every member change writes an `admin.members.*` audit entry. Also changed: role endpoints answer JSON when the client asks for it (`Accept: application/json`), and empty personal-permission entries are dropped instead of failing validation. `Tests\Feature\Admin\MemberAdminTest`. |

## 3. Known remaining risks (not fixed yet)

| ID | Risk | Plan |
|---|---|---|
| K1 | ~~Laravel 10 out of security support~~ **Resolved:** upgraded to Laravel 13.46 (PHP 8.3+), ADR-012. | Keep within the supported Laravel release window; CI runs on PHP 8.3. |
| K2 | ~~`composer audit` advisories~~ **Resolved:** after the upgrade `composer audit` reports no advisories. | CI runs `composer audit` on every push. |
| K3 | The PayPal integration is IPN / Payments Standard (legacy API). | Phase "monetization": a provider abstraction and modern Orders/Webhooks API. Live payments only with merchant-configured credentials. |
| K4 | BBCode output is now audited (S21–S23). Remaining `{!! !!}` uses are admin-authored HTML widgets (`forums/index` sidebar HTML widget) and server-built markup (`styled_name`, forum icons, Plan stat values in `profile/public`). Legacy usernames created before S24 may still contain markup; server-side output escapes them. | Move admin HTML widgets through the same sanitizer; re-check Plan stat formatting when the stats module is extracted. |
| K5 | Pterodactyl code exists but is experimental and unused. | Must stay off and must not be marketed as an integration until it is finished and tested. |
| K6 | Game-art images in `public/images/games/` (weapon renders) may be third-party copyrighted. | Replace with original or licensed art before selling. |
| K7 | ~~`UpdateLastSeen` writes on every request~~ **Resolved:** at most one write per member per minute (`LastSeenTest`); the SPA middleware was removed and the online widgets are cached. | — |

## 4. How this was verified

* `php artisan migrate:fresh --seed` on an empty MySQL 8 database (Docker, local only): all 114 migrations and the seeders pass.
* `php vendor/bin/phpunit`: 37 tests pass, run against the separate `echo_test` database. `tests/TestCase.php` refuses any database whose name does not end in `_test`.
  * `RouteSmokeTest` requests every parameterless GET route as a guest, a member and an admin, and asserts there is no 5xx.
  * `SecurityRegressionTest` covers S3, S4, S7, S9, S10, S12 and S13.
* `git grep` for the removed secret values finds nothing in this repository.
