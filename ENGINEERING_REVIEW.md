# Engineering review — whole codebase (2026-12-09)

This is the due-diligence pass required by the "product engineering" brief. Each finding lists the problem, why it matters, where it is, the fix, and its status. **Status is honest:** ✅ fixed with a test, 🟡 partly fixed, ⬜ planned (see the roadmap phase).

The numbers come from scripted scans of this repository. Re-run the commands in §4 to refresh them.

## 1. Snapshot

| Metric | Value | Comment |
|---|---|---|
| Routes | 318 | One `routes/web.php`, plus module routes |
| Controllers > 10 KB | 10 | `AdminController` 44 KB (god class), `ServerController` 23 KB, `ConversationController` 19 KB |
| `User` model | 44 KB | XP, levels, cosmetics, bans, groups, Steam and Minecraft in one class |
| Largest views | `profile/public` **299 KB**, `servers/show` **168 KB**, `layouts/navigation` 55 KB | Logic, queries, inline JS and CSS mixed with markup |
| Inline `<script>` / `<style>` blocks in views | 96 / 22 | Not cacheable, not linted, duplicated helpers |
| Hard-coded Tailwind colour utilities | ≈ 8,700 | Blocks theming until replaced by design tokens |
| Form Requests / Policies / Jobs | 2 / 6 / 2 | Validation and authorization mostly inline in controllers |
| Blade files with direct model queries | 30+ | e.g. `forums/index` (5), widgets, dashboards |
| Tests | 62 (after this pass) | Smoke, security, XSS, module kernel, architecture |

## 2. Findings

### Security (see SECURITY_REMEDIATION.md for the full list)

| ID | Problem | Why it matters | Fix | Status |
|---|---|---|---|---|
| R1 | BBCode renderer passed raw HTML; quotes were decoded back to HTML; embeds used inline JS | Stored XSS on every page that shows user content | Escape first, autolink text only, allow-list sanitizer | ✅ S21–S22, `XssRegressionTest` |
| R2 | Client-side templates (`chat-box`, `search`, `admin/badges`, `servers/show`) used `innerHTML` with untrusted data | Stored XSS, including on admin pages | Escape every interpolation | ✅ S23 |
| R3 | No username policy at registration; Steam names used verbatim | Markup in names; 500 error on duplicate Steam names | `App\Support\Username` | ✅ S24 |
| R4 | Admin-authored HTML widgets are rendered raw | Admin is trusted, but a compromised admin account becomes persistent XSS | Pass through the same sanitizer | ⬜ Phase 7 |
| R5 | Framework (Laravel 10) and 18 packages with advisories | Unpatched vulnerabilities | Framework upgrade | ✅ Laravel 13.46, `composer audit` clean (ADR-012) |

### Architecture

| ID | Problem | Why | Fix | Status |
|---|---|---|---|---|
| A1 | `AdminController` (44 KB) handles users, groups, forums, settings and more | Untestable, merge conflicts, permission checks scattered | Split per admin area into `Admin\*Controller` with Form Requests and Policies, while building the new Admin CP | 🟡 Access is now per area (ADR-018); members area split out (`AdminMember*Controller`, Form Requests, `MemberRoles`/`MemberAccounts`/`MemberModeration`; ADR-020); forums, topics, posts, servers and settings are still in `AdminController` (about 26 KB) |
| A2 | `User` model (44 KB) contains XP, levels, cosmetics and integrations | Every feature is coupled to the user model; module extraction is blocked | Move XP to a `gamification` ledger service; integrations to their modules; keep relations and accessors only | ⬜ Phase 5 |
| A3 | Views of 170–300 KB contain queries, business rules and JS | N+1 risk, no reuse, impossible to theme | Rebuild as view components fed by controllers/view models during the frontend rebuild | ⬜ Phase "Frontend" |
| A4 | Custom SPA router (`public/js/spa-router.js` + `HandleSPARequests`) cuts HTML with a regex | Breaks scripts and Alpine state on navigation; fragile; a second rendering path | Remove; use normal page loads with prefetch, and fetch only for genuinely partial UI | ✅ removed (middleware, JS and CSS) |
| A5 | Two `SidebarManager` services | Duplicate code paths | Removed the unused `App\Services\Sidebar\SidebarManager` | ✅ |
| A6 | Three ban middlewares (`site.ban.enforce`, `check.banned`, `global.ban.check`) with overlapping logic | Inconsistent behaviour depending on route | Merge into one `EnforceSiteBan` with clear rules | ⬜ |
| A7 | Settings read ad hoc (`Setting::where('key', …)` in controllers, services and views; no cache) | Repeated queries; no types; no single source of truth | Typed, cached `SettingsRepository` and `CommunitySettings` | 🟡 this pass |
| A8 | Customer identity hard-coded (names, domains, offline page, social card image) | Not reusable by another customer | `config/product.php` + database settings; offline page made generic | 🟡 |
| A9 | Public theme and admin share one layout and one CSS bundle | A broken theme breaks the admin panel | Separate Admin CP layout, bundle and tokens | ⬜ Phase "Admin CP" |
| A10 | Only 2 Form Requests, 6 Policies | Validation and authorization are inconsistent and hard to audit | Introduce per area as each area is rebuilt; architecture test for admin routes having authorization | ⬜ |

### Data and performance

| ID | Problem | Fix | Status |
|---|---|---|---|
| D1 | Queries in Blade (`forums/index`, widgets, dashboards) | Move to controllers or view composers with eager loading | ⬜ with the frontend rebuild |
| D2 | `UpdateLastSeen` writes on every request | Throttle to once per minute per user (cache key) | ⬜ |
| D3 | Duplicate migrations for the same tables (`settings` ×2, notifications/site_notifications) | Made idempotent and guarded; no renames (installed bases) | ✅ previous pass |
| D4 | Unbounded history tables (audit logs, chat messages, server stats) | Retention settings plus a scheduled prune command | ⬜ |
| D5 | Hot-path indexes | Checked: `posts(topic_id,user_id)`, `topics(forum_id,last_post_at,…)`, `chat_messages(chat_room_id,created_at)` exist | ✅ verified |

### Frontend

| ID | Problem | Fix | Status |
|---|---|---|---|
| F1 | Pusher errors stopped Alpine (menus stuck open) when realtime is not configured | Echo created only when configured | ✅ |
| F2 | 96 inline scripts, duplicated `escapeHtml` helpers, `onclick` strings | Move to Vite modules per feature | ⬜ Frontend rebuild |
| F3 | ≈ 8,700 hard-coded colour utilities | Design tokens as CSS variables + Tailwind theme mapped to tokens | ⬜ Phase 7 |
| F4 | Accessibility: icon-only buttons without labels, colour-only states | Audit during the rebuild | ⬜ |

## 3. Order of work

1. Security fixes with tests (done in this pass: R1–R3).
2. Quality tooling (Pint, static analysis, CI workflow) so the refactors below are checked automatically.
3. Settings and identity (A7, A8), then the Admin CP shell (A9), then the theme system and the frontend rebuild (A3, A4, F2, F3).
4. Licensing, installer and updater.
5. Module extractions (A2) and controller splits (A1) feature by feature, each behind characterization tests.

## 4. How to reproduce the numbers

```powershell
(php artisan route:list --json | ConvertFrom-Json).Count
Get-ChildItem resources\views -Recurse -Filter *.blade.php | Sort-Object Length -Descending | Select-Object -First 8
Get-ChildItem resources\views -Recurse -Filter *.blade.php | Select-String '<script' | Measure-Object
```
