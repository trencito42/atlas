# ECHO — Project Audit & Product Discovery

**Scope:** read-only static audit of `C:\Users\stefan\Documents\echo\app` (the Laravel root). Nothing was modified, installed, migrated, or executed against the app. Secrets found in code are referred to by location only; their values are intentionally not reproduced.

## 0. How to read this report (coverage & limits)

- **Static analysis only.** The snapshot has no `vendor/`, `node_modules/`, `.env`, `storage/`, or database. Nothing could be run, so **no feature is "verified working at runtime"**. Statuses below mean "implemented in code as traced", not "tested in production".
- **Depth.** ~27.5k lines of PHP in `app/`, 111 migrations, ~280 route lines, ~300 Blade views. I read in full: licensing (service, middleware, API controller, command, standalone license server), kernel/middleware, console schedule, routes (api/web/test), PayPal IPN, BBCode service (partly), XP/achievement logic, server query/RCON layer (signatures + driver map), config, docs, scripts. I **sampled** (grep + targeted reads) controllers such as Admin, Topic, Post, Conversation, Chat, Status, and the Cs16/Cs2/Plan repositories. Anything not traced is marked *Unable to verify*.
- **Identity.** The code is branded **LastCS / EliteGames / "Echo" (footer links to `echo.xodo.ro`, `resources/views/layouts/app.blade.php:624`)** interchangeably. See §13 — this is itself a commercialization blocker.

---

## 1. Executive summary

**What you have:** a large, feature-rich **Laravel 10 monolith (Blade + Tailwind + Alpine + a hand-rolled SPA router)** that is a *gaming-community forum with deep game-server integration*. It started as a CS 1.6 community site (LastCS) and grew: forums, status feed, DMs, chat rooms, XP/levels/achievements/badges, group-based permissions with per-group styling, cosmetics, PayPal subscriptions, SourceBans ban/appeal integration, RCON server console, and live server status for 6 game types. It is a genuine, working-looking product with real depth — **not** a template.

**What it is not (yet):** a distributable software product. It is a **single-tenant production site's codebase** with that site's identity, a real PayPal receiver address, default DB credentials/host for a specific production server, debug/test routes, backup files, a self-built license system that is **mocked, inconsistent, and trivially bypassable**, no installer, no updater, no versioning, ~25 tests that are Laravel Breeze boilerplate, and no automated QA.

**Brutal one-liner:** strong *feature surface* (≈7/10), weak *product engineering* (≈2–3/10). The distance to "sellable" is mostly packaging, hardening and de-branding — not new features — but it is large and unglamorous.

**Verdict:** potential as a niche standalone product — **yes, conditionally**. Its defensible niche is "community platform for game-server communities" (not "forum software"). Generic forum is a lost market (Discourse, XenForo, Flarum, phpBB are free or entrenched). The game-server layer + gamification + SourceBans bridge is the only real differentiator, and it needs hardening before anyone pays for it.

---

## 2. Repository & technology overview

| Item | Finding | Evidence |
|---|---|---|
| Framework | Laravel `^10.10`, PHP `^8.1` | `composer.json` |
| Auth | Breeze (Blade) + Sanctum + Steam OpenID (Socialite provider) | `composer.json`, `routes/auth.php`, `Auth/SteamController.php` |
| Authorization | `spatie/laravel-permission` (roles) **plus** a custom group-permission system (`Group`, `group.permission` middleware, Gates) | `AuthServiceProvider.php:18-65`, `RequireGroupPermission.php` |
| Frontend | Blade + Tailwind 3 + Alpine 3 + Vite 5; custom SPA-navigation JS (`public/js/spa-router.js`, `HandleSPARequests`); Chart.js activity graph | `package.json`, `resources/js/*` |
| Realtime | `laravel-echo` + `pusher-js` client, `NotificationReceived implements ShouldBroadcast`; **default `BROADCAST_DRIVER=null`** → off unless configured. Chat is HTTP (polling-style endpoints), not websockets | `config/broadcasting.php:18`, `routes/channels.php`, `ChatController` |
| Game libs | `xpaw/php-source-query-class`, `xpaw/php-minecraft-query` | `composer.json` |
| Other | `jbbcode` (BBCode), `spatie/laravel-sitemap`, `jenssegers/agent`, Guzzle | `composer.json` |
| Defaults | `CACHE_DRIVER=file`, `SESSION_DRIVER=file`, `QUEUE_CONNECTION=sync` | `config/cache.php:18`, `session.php:21`, `queue.php:16` |
| DB | MySQL/MariaDB assumed; uses `REGEXP`, `sounds like`, `HOUR()`, `FLOOR()` raw SQL (MySQL-only) | `Models/User.php:43`, `routes/web.php` user-search |
| Size | 27,514 PHP lines in `app/`; `User.php` 1,334 lines; `AdminController.php` 1,111 lines | `wc -l` |
| Language of docs | Romanian | `README.md`, `INSTALARE.md`, `VANZARE.md` |

**Repo hygiene (negative):** `.backup`/`.bak` files in source (`Auth/*.php.backup`, `ChatController.php.bak`, `chat-box.blade.php.bak`, `navigation.blade.php.bak`, `503.blade.php.backup`, `server_players_backup.blade.php`); a `testss/` folder with ~40 debug scripts and zero-byte junk files named `-`, `-d`, `-H`, `mention,`, `ip`, `name`; `topic_replied,` empty file at root; `public/.idea/` (IDE config incl. `sshConfigs.xml`); `public/context-menu-test.html`, `debug-context-menu.html`, `spa-test.html`, `test-js.html`; root-level `test-*.php`; **no git repository** in this folder.

---

## 3. Complete feature inventory

Legend for status (§4 uses the same codes): **FI** fully implemented · **II** implemented-incomplete · **PW** partially working · **UI** UI-only/mock · **UN** present but unused · **BR** broken/likely broken · **DOC** docs-only · **UV** unable to verify.

### 3.1 Community & forum
| Feature | What it actually does | Evidence |
|---|---|---|
| Registration / login / reset / email verification | Standard Breeze flows; `verified` middleware on posting/servers/subscriptions; `user:create-admin` and `EnforceVerification` commands | `routes/auth.php`, `RegisteredUserController`, `Console/Commands/EnforceVerification.php` |
| Steam login & linking | OpenID via Socialite provider; link/unlink; Steam profile sync via `SteamWebApiService`; `SteamIdConverter` | `Auth/SteamController.php`, `Services/SteamWebApiService.php`, `Support/SteamIdConverter.php` |
| Forums / categories / subforums | `forums` table with `type`, `icon`, `sort_order`, `server_id`; admin move up/down; per-forum access via `Gate access-forum` | migrations `…170320_create_forums`, `Models/Forum.php`, `routes/web.php:298-304` |
| Topics | CRUD, sticky (`pin`), lock, move, `is_important`, slugs, follow/unfollow | `TopicController`, `FollowController`, migrations (`add_slug_to_topics`, `add_is_important_to_topics`) |
| Posts / replies | CRUD, edit, delete, post anchors, post likes (throttled 60/min) | `PostController`, `PostLikeController`, `public/js/post-anchor-handler.js` |
| Best answer | Mark/unmark post as best answer; XP reward `xp.best_answer=50` | `BestAnswerController`, `config/xp.php` |
| BBCode editor | jBBCode + custom definitions (quote, code, spoiler, color, size, lists, hr), URL→rich embeds (image, YouTube, internal topic/post/profile/server link cards); toolbar + live preview endpoint | `Services/BbcodeService.php` (472 lines), `components/bbcode/*`, `POST /bbcode/preview` |
| Drafts / autosave | Server-side draft store, `draft-autosave.js` | `DraftController`, `Models/Draft`, `resources/js/draft-autosave.js` |
| Attachments | Uploads to **private** disk, per-group MIME/size/executable permissions, download controller, admin usage stats | `AttachmentController`, `Admin/AttachmentController`, `Models/Attachment.php` (326 lines) |
| Search | Page + JSON API endpoint (`/search`, `/api/search`); `SimilarTopicsController` (suggest similar while posting) | `SearchController`, `SimilarTopicsController`. Backend is SQL `LIKE` (UV for exact algorithm) |
| Mentions | `@` autocomplete endpoint + `Mentioned` notification | `MentionController`, `Notifications/Mentioned.php` |
| Following | Follow users and topics; "following" page; personalized feed with preference toggles | `FollowController`, `FollowingController`, `FeedController`, migration `add_best_answer_and_follow_system`, `add_feed_preferences_to_users` |
| Status updates (social wall) | Short posts, replies, likes on both, per-group length limits | `StatusUpdateController` (360 lines), 4 status tables |
| Private messaging | Conversations, participants (add/remove/leave), replies, system messages, policy-checked | `ConversationController` (450), `ConversationPolicy` |
| Chat rooms | Global chat + rooms, replies (`parent_id`), likes, prune, per-room admin | `ChatController`, `Admin/ChatRoomController`, `chat_rooms`, `chat_messages`, `chat_room_participants` |
| Notifications | Laravel database notifications (13 types) + per-type user prefs + admin announcements + optional Pusher push | `app/Notifications/*`, `Events/NotificationReceived`, `public/js/notifications-live.js` |
| Reporting content | **No content-report/flag feature found** (only unban *appeals* and a contact form) | grep: no `Report` model/controller |
| Moderation | Lock/pin/move/delete, site bans with expiry (`site_banned_until`), ban-bypass permissions, banned-words filter (`ContentFilterService`), audit log | `BanController`, `EnforceSiteBan`, `Services/ContentFilterService.php`, `AuditLogger` |
| Reactions / bookmarks / tags | **Only "like"** exists. **No tags, no bookmarks, no multi-emoji reactions** | no matching models/migrations |
| Presence | `UpdateLastSeen` middleware; "online" widgets; in-game presence via `server_presence` | `Middleware/UpdateLastSeen`, `Models/ServerPresence`, `widgets/online_players` |
| Members directory, public profiles | Sorting/filtering, public profile with Minecraft stats, activity graph, cover/avatars, member titles | `MembersController`, `ProfilePublicController` |
| Static/support | Help, rules, contact form, terms, privacy | `SupportController`, views |
| URL shortener | Admin-managed short keywords served at `/{keyword}` (catch-all, last route) | `UrlShortenerController`, `UrlRedirectController`, `routes/web.php:551` |
| Sitemap / PWA | `sitemap:generate` daily; `manifest.json`, `service-worker.js`, `offline.html` | `Console/Kernel.php`, `public/` |

### 3.2 Gamification (how it really works)
- **XP storage:** `users.base_xp` (raw), `users.total_xp` (decimal, multiplied). `User::addActivityXp($raw)` adds `raw` to `base_xp` and `raw × multiplier` to `total_xp` and saves (`Models/User.php:~925-945`). Multiplier = `max(group.xp_multiplier, individual multiplier if unexpired)`; weekend global multiplier config exists (`config/xp.php`, `XpMultiplierService`).
- **XP rules (config):** post 5, status 3, like received 2, like given 1, status like received/given 2/1, daily login 10 (10-day streak cap), best answer 50 (`config/xp.php`).
- **Two parallel XP definitions:** *event-driven* (`addActivityXp`) vs *recomputed from counts* (`getCalculatedXpAttribute`, used only to **seed baseline** when `base_xp` is null, and by `xp:recalculate`). They can disagree: deleting content doesn't clearly reverse XP; recalculation ignores multipliers. *Needs a single ledger.* No XP transaction table exists (`reputation_transactions` was created then dropped: migrations `…120000_create_reputation_transactions` / `…121500_drop…`).
- **Levels:** `levels` table (`min_xp`, `max_xp`, color, icon, `is_default`, `sort_order`), admin CRUD, `assignLevel()` on user creation (`UserObserver`), `LevelUnlocked` notification. Seeder defines Newcomer→…→Legend with *gaps between max_xp and next min_xp* (e.g. 20 vs 25; 120 vs 125) — harmless if lookup uses `min_xp ≤ xp`, but confirm (UV).
- **Achievements:** `achievements` + `achievement_criteria` (multi-criterion with logic) + `user_achievements`. `AchievementService` evaluates criteria types: posts, likes received/given, best answers, status updates, followers/following, topics, member days, achievements count, login streak, Steam linked, profile complete. **Mismatch:** `getAvailableCriteriaTypes()` (the admin UI list) exposes only **5** types (posts_count, topics_count, member_days, achievements_count, steam_linked) while the evaluator implements ~14 → admin can't create most supported criteria (II). Triggered by `CheckAutoAchievements` / `…OnLogin` listeners and `achievements:sync`.
- **Badges:** `badges`, `user_badge`, favorite-award badge, admin badge manager, `badges` seeded from `public/images/badges/*`; `RemoveUserBadge` command.
- **Cosmetics:** purchasable/equippable profile cosmetics (frames etc.), admin CRUD, preview component (`CosmeticController`, `Admin/CosmeticAdminController`, `…create_cosmetics_tables`).
- **Reputation:** README claims a reputation system; `ReputationController` exists but the ledger table was dropped → **PW/UN** (UV).
- **Leaderboards:** `StatsController` + `/stats` page exists; *content not traced* (UV).

### 3.3 Gaming & server integrations (the real differentiator)
| Capability | Implementation | Evidence | Status |
|---|---|---|---|
| Supported game types | **Minecraft, CS2, CS 1.6, SA-MP, RageMP, FiveM** (DB enum) | `…create_servers_table.php:15`, `ServerQuery/QueryManager.php` | FI (query) |
| Query drivers | `SourceDriver` (Source + GoldSource, with port-guessing fallbacks), `MinecraftDriver`, `SampDriver`, `RageMpDriver`, `FiveMDriver`; unknown game ⇒ offline stub | `Services/ServerQuery/*` | FI / UV runtime |
| Monitoring | `PingServersJob` every minute → `server_stats` history (players, map, online, ping); `servers:detect-players` every 2 min; players-cache refresh every 5 min | `Console/Kernel.php`, `Jobs/*` | FI |
| Public server pages & widgets | Index/show with 2-hour-bucket history charts, online players widget, per-server forums | `ServerController` (549), `widgets/server_*` | FI |
| In-game ↔ site presence | `user_server_sessions`, `server_presence`, "playing on…" component | `Models/ServerPresence`, `components/playing-server` | PW (UV) |
| **CS 1.6 plugin DB stats** | Reads the community's AMXX stats DB: weapons, kills, headshots, rounds, ranks | `Services/Cs16Plugin/Cs16PluginRepository.php` (755) + migration fields | FI (but schema-specific to one plugin) |
| **CS2 plugin DB stats** | Same pattern for CS2 | `Services/Cs2Plugin/Cs2PluginRepository.php` | FI (plugin-specific) |
| **Minecraft Plan analytics** | Reads Plan (Player Analytics) DB; per-player stats API `/api/plan/player/{uuid}`; Minecraft account linking by UUID | `Services/Plan/PlanDatabaseService.php` (782), `MinecraftAccountLinkingService`, `Api/MinecraftLinkController` | FI (**hard-coded default host/credentials in `config/plan.php`**) |
| **SourceBans integration** | Per-server SourceBans DBs: ban check on login (by Steam64), ban display, **unban-appeal workflow** with notifications | `Services/Sourcebans/*`, `Models/Sourcebans/*`, `Listeners/CheckSourcebansOnLogin`, `AppealController`, `unban_appeals` | FI — **rare, valuable** |
| **RCON console** | Admin web console: arbitrary command, restart, restart-round, pause, change map (map list), kick, say, status, test connection (Source RCON packet protocol implemented by hand) | `RconService.php` (545), `Admin/ServerManagementController` (486), `admin/servers/console.blade.php` | FI (UV runtime) |
| Pterodactyl | Service wraps Application/Client API (host/keys via DB settings) — **no controller/route references it** | `Services/PterodactylService.php` (only self-referenced) | **UN** |
| Per-server encrypted creds | `sb_db_password`, `cs16_db_password` use `encrypted` cast | `Models/Server.php:37-39` | FI. `rcon_password` encryption **not confirmed** (UV) |
| XenForo migration | `migrate:xenforo` (320 lines) imports from XenForo | `Console/Commands/MigrateXenforo.php`; `reset_imported_password` email | II — real asset for conversion marketing |

### 3.4 Monetization
- **Subscription plans** (`subscription_plans`, `user_subscriptions`, `subscription_transactions`), plan → group (perks, XP multiplier, badge), gifting, cancellation, expiry warnings (daily command + 4 notification types), nightly benefit re-application, admin management of active subs/transactions. **PayPal IPN only** (no Stripe, no PayPal REST/subscriptions API). Evidence: `PayPalController`, `UserSubscriptionController`, `Admin/AdminSubscriptionController` (468), `Console/Commands/CheckSubscriptionExpirations`.
- **Supporter perks:** longer status length, larger attachments, custom group CSS/legend, member titles.

### 3.5 Administration
Dashboard stats, users (edit, role assign, permissions JSON, verify, ban/unban, XP multiplier, delete), forums, topics/posts moderation lists, groups (+ slug, legend, custom CSS), levels, achievements, badges, cosmetics, sidebar widget manager (`SidebarManager`/`SidebarWidget`), URL shortener, chat rooms, attachments, announcements, mail log viewer (`MailLog`, listeners on sent/failed), **audit log** (`AuditLog`/`AuditLogger`), **advanced user activity log** (IP/geo/hour/action stats; middleware **disabled** "causing performance issues", `Kernel.php:43`), maintenance mode manager (with emergency-disable GET route), settings (banned words, member title), run scheduler / clear cache / optimize from the UI. Evidence: `AdminController` (1,111), `Admin/*`.

### 3.6 Things that do **not** exist (verified by absence)
Plugin/module architecture · themes (user theme columns were *dropped* twice: `…drop_theme_customization_columns_from_users_table` ×2) · webhooks · public documented REST API (README claims "REST API complet documentat"; `routes/api.php` is ~10 ad-hoc endpoints) · 2FA (README says "2FA ready"; **zero** matches for two-factor/TOTP) · i18n (no `lang/`, UI hard-coded) · multi-community/multi-tenant · import/export besides XenForo · tags · bookmarks · content reporting/flagging · email digest · installer/updater · automated backups in-app.

---

## 4. Feature implementation status matrix

| # | Feature | Status | Key evidence / reason |
|---|---|---|---|
| 1 | Auth, verification, password reset | FI | Breeze routes + tests (boilerplate) |
| 2 | Steam login/link | FI | `SteamController` (232 lines) — UV runtime |
| 3 | Forums/topics/posts | FI | controllers + policies + Gates |
| 4 | Group-based permissions | FI (complex) | `RequireGroupPermission`, 20+ Gates; *dual role+group model* is confusing |
| 5 | BBCode + embeds | II | Works; **XSS review needed** (§8) |
| 6 | Attachments | FI | private disk, permission-gated; MIME from server-side `getMimeType()` |
| 7 | Drafts | FI | `DraftController` |
| 8 | Search | II | basic; no relevance/fulltext (UV) |
| 9 | Status wall | FI | |
| 10 | DMs | FI | policy-protected |
| 11 | Chat rooms | II | HTTP-based, no websockets; `.bak` present |
| 12 | Notifications (DB + prefs) | FI | |
| 13 | Live push notifications | II | requires Pusher config; default driver null |
| 14 | XP / levels | PW | two XP definitions; no ledger (§3.2) |
| 15 | Achievements | II | admin UI exposes 5/≈14 criteria types |
| 16 | Badges / cosmetics | FI | |
| 17 | Reputation | UN/PW | table dropped |
| 18 | Server monitoring (6 games) | FI | drivers + scheduler |
| 19 | CS16/CS2/Plan stats | FI, **plugin-specific** | repositories |
| 20 | SourceBans + appeals | FI | |
| 21 | RCON console | FI | needs hardening (§8) |
| 22 | Pterodactyl | UN | never invoked |
| 23 | PayPal subscriptions | II | IPN works in principle; hard-coded receiver; non-atomic (§8) |
| 24 | Subscription lifecycle | FI | commands + notifications |
| 25 | Admin panel | FI | breadth good; code concentrated in 1,111-line controller |
| 26 | Advanced user logging | **Disabled** | `Kernel.php:43` |
| 27 | **License system** | **BR / mock** | §11 |
| 28 | XenForo migrator | II | |
| 29 | PWA/offline | II | `service-worker.js` (UV) |
| 30 | 2FA | **DOC only** | README claim, no code |
| 31 | Public REST API | **DOC only / minimal** | |
| 32 | Tests | **Boilerplate only** | `tests/` = Breeze defaults |
| 33 | Installer / updater | **Absent** | |

---

## 5. System architecture

```mermaid
flowchart LR
  B[Browser: Blade + Alpine + SPA router] -->|HTTP| W[Laravel 10 'web' group]
  W --> MW[Middleware: UpdateLastSeen, License*, HandleSPA, auth/verified/site.ban/group.permission]
  MW --> C[Controllers ~50]
  C --> S[Services: BBCode, Achievement, XP, ServerQuery, Rcon, Sourcebans, Plan, Cs16/Cs2 repos]
  C --> M[(MySQL: ~60 tables)]
  S --> M
  S -->|UDP/TCP| G[Game servers: Source/GoldSrc, Minecraft, SA-MP, RageMP, FiveM]
  S -->|RCON TCP| G
  S -->|2nd DBs| X[(SourceBans DBs, CS16/CS2 plugin DBs, Plan DB)]
  C -->|IPN| PP[PayPal]
  SCH[Scheduler: ping 1m, detect 2m, cache 5m, daily sitemap/subs, hourly license] --> S
  W -. optional .-> PU[Pusher via Echo]
  MW -. every request .-> L[License server over HTTPS]
```

**Entry points:** `public/index.php` → `Http/Kernel` → `routes/web.php` (569 lines; includes `routes/test.php`), `routes/api.php`, `routes/channels.php`. **Scheduler** (`Console/Kernel.php`) needs system cron — undocumented in the packaged installer path beyond `INSTALARE.md` (UV).

**Key flow — Server status:** `PingServersJob` → `QueryManager::driverFor(game_type)` → driver (`SourceQuery`/Minecraft/…) → `server_stats` row → `HomeController`/`ServerController` read latest via correlated subquery (`MAX(queried_at)`) → Blade widgets.

**Key flow — Posting XP:** `PostController::store` → (group permission check, content filter) → `Post` created → `User::addActivityXp(config xp.per_post)` → level re-evaluation / `LevelUnlocked` → `CheckAutoAchievements` → `AchievementEarned` notification (flow inferred from listeners + model; exact call-sites UV).

**Key flow — Subscription:** PayPal → `POST /subscriptions/ipn` → `verifyIPN` (posts back to paypal.com) → receiver/amount/duplicate checks → `User::subscribeToPlan` → group sync + notifications.

---

## 6. Database overview

111 migrations (`database/migrations`, 2014 → 2025-10-11). Major tables (grouped):

- **Identity:** `users` (extended ~60 columns by *alter* migrations: profile, steam, minecraft, notification prefs ×≈12, XP, ban, permissions JSON, feed prefs), `password_reset_tokens`, `personal_access_tokens`, Spatie permission tables, `groups`, `group_user`, `user_logins`.
- **Forum:** `forums` (+ server_id, type, icon, sort_order, perf indexes), `topics` (+ slug, important, indexes), `posts` (+ like_count), `post_likes`, `drafts`, `attachments`, best-answer & follow tables.
- **Social:** `status_updates` (+likes, replies, reply-likes), `conversations`, `messages`, `conversation_participants`, `chat_rooms`, `chat_messages`, `chat_message_likes`, `chat_room_participants`, `notifications` (created **twice**; "fix_notifications_tables" migration).
- **Gamification:** `levels`, `achievements`, `achievement_criteria`, `user_achievements`, `badges`, `user_badge`, cosmetics tables.
- **Servers:** `servers` (game_type enum, per-game DB cred columns, RCON fields, SourceBans sid), `server_stats`, `server_presence`, `user_server_sessions`, `unban_appeals`.
- **Money:** `subscription_plans`, `user_subscriptions`, `subscription_transactions`.
- **Ops:** `settings` (created **twice**), `mail_logs` (created **twice**), `audit_logs`, `advanced_user_logs`, `sidebar_widgets`, `shortened_urls`, `cache`, `failed_jobs`.

**Integrity/maintainability issues:**
1. **Duplicate `create_*` migrations** (`settings` ×2: `…170350` & `…_000003`; `mail_logs` ×2: `…_000002` & `…_000004`; `notifications` ×2; theme-column drop ×2). A fresh install may fail or silently skip — *must be tested on an empty DB* (UV; I did not run migrations).
2. Out-of-order/oddly dated migrations (`2023_…`, `2024_…` placed before the base tables they alter).
3. `users` is a god-table; permission arrays as JSON (`user_permissions`) bypass relational integrity.
4. Ping history `server_stats` grows 1 row/server/min with no pruning command found (≈525k rows/server/year) — scalability risk.
5. Floats for XP (`decimal`/float cast) — rounding drift; money stored as plan price float comparisons (`floatval($amount) !== floatval($plan->price)` — fragile).
6. FK/cascade coverage not audited per-table (UV).
7. MySQL-specific SQL prevents SQLite test DB use.

---

## 7. Integrations overview

| Integration | Direction | Notes |
|---|---|---|
| Steam OpenID / Web API | out/in | key via env |
| PayPal IPN | in + callback | live endpoint hard-coded to `paypal.com` (no sandbox switch) |
| SourceBans DBs | direct DB | per-server connection, **plain DB access to third-party schema** |
| CS16 (AMXX) / CS2 plugin DBs | direct DB | tied to specific plugins' table names |
| Plan (Minecraft analytics) | direct DB | defaults point at a real host |
| Pterodactyl | HTTP | unused |
| RCON | TCP | admin only |
| Pusher | WS | optional |
| Mojang UUID lookup | HTTP | `POST /api/minecraft/lookup-uuid` (public) |
| License server | HTTPS | **mandatory on every request** (see §11) |
| SMTP | out | `SMTP_SETUP.md`, mail log listeners |

---

## 8. Security findings

> Static review only; nothing exploited. "Confirmed in code" = visible in source; "Needs verification" = plausible, not traced end-to-end.

### Critical
- **C1 — Hard-coded production credentials & host in distributable code.** `config/plan.php` ships a default Plan DB **host, DB name, username and password** as `env()` fallbacks (lines ~14–20). *Confirmed in code.* Anyone who receives the package gets them. Rotate immediately and remove defaults. (Values deliberately not repeated here.)
- **C2 — License server and "valid keys" shipped inside the product.** `app/Http/Controllers/Api/LicenseApiController.php` contains hard-coded valid domains and license keys (mock validator), exposed at public `POST /api/license/validate|register` and `GET /api/license/check/{domain}`. The standalone license server is **copied into the web root** (`public/api/{index,functions,cli}.php`, **`public/api/licenses.json`, `public/api/license_requests.log`**) and also `xodo-license-api/` with `licenses.json` containing real-looking keys/domains and `ADMIN_TOKEN`/`ENCRYPTION_KEY` constants defined in `functions.php:12-15`. *Confirmed in code.* The license database and admin token would be web-readable/guessable on a customer install. Also `Access-Control-Allow-Origin: *` on that server. Treat all existing keys/tokens as compromised.
- **C3 — Unauthenticated test/debug routes in production path.** `routes/web.php:7` unconditionally `require`s `routes/test.php` ("remove in production" comment). `GET /test-email` and `GET /test-custom-email` have **no auth**: they send mail to `User::first()` and the first returns mail config (host, port, username, from) and **full exception traces**. `GET /api/debug/auth` (`routes/api.php`) returns session id and CSRF token. `GET /test/users/search`, `/spa-test`, `/test/draft-system`, `/demo/context-menu` also present. *Confirmed in code.*

### High
- **H1 — Licensing can be bypassed by deleting one line** (customer owns PHP source): remove `LicenseValidationMiddleware` from `Http/Kernel.php:41`. Offline "protection" is only a speed bump (§11).
- **H2 — Licensing is a self-inflicted availability risk:** middleware runs on **every web request**; only *valid* results are cached (1 h). If the license server is slow/down/misconfigured, **each request blocks up to 10 s** on an HTTP call and then **403s the entire site** (including `/admin`). `LicenseService.php:40-45`, `:63`; middleware 403 page. Customers' communities would go down because of *your* server.
- **H3 — Unrestricted RCON command execution surface.** `executeCommand` forwards admin-supplied text to the game server console (`ServerManagementController`). Admin-gated, but any admin-panel compromise ⇒ game-server takeover; no command allow-list, rate limit, or per-command audit seen (UV on audit).
- **H4 — Stored XSS risk in BBCode output.** `{!! BbcodeService->parse() !!}` is used in ≥10 views (`components/bbcode/render.blade.php:1`, conversations, admin lists). jBBCode default definitions interpolate `{param}`/`{option}` into HTML; custom `[color]`/`[size]` are sanitized, but `[quote]` content is passed through `htmlspecialchars_decode` (`BbcodeService.php:~135`) **after** parsing, and URL embeds place URLs into attributes/inline `onclick` (line ~191). Whether raw `<script>`/event-handler HTML in user input is escaped *before* parsing is **not proven in the code I read**. *Needs verification with a test payload set* — highest-value item for a manual pen-test.
- **H5 — Mass-assignment surface on `User`.** Large `$fillable`; admin `updateUser` sets `total_xp`, `user_permissions` JSON etc. Normal users go through `ProfileUpdateRequest` (not audited per-field) — UV for privilege fields (`is_site_banned`, `user_permissions`, `total_xp`).

### Medium
- **M1 — PayPal IPN:** hard-coded receiver email in source (`PayPalController.php:~37`, personal address — blocks reuse by any buyer and leaks identity); `Log::info('PayPal IPN received', $request->all())` logs full payload; duplicate check happens **before** insert without a unique DB constraint/transaction (race ⇒ double grant); refunds handled but partial-refund logic not traced; legacy IPN (no webhook signature, `webscr` URL fixed to production).
- **M2 — CORS `allowed_origins: ['*']`** (`config/cors.php:22`) on `/api/*` (credentials off, so limited impact).
- **M3 — Defaults unsafe for production:** `QUEUE_CONNECTION=sync`, `file` sessions/cache, `SESSION_SECURE_COOKIE` unset; seeder creates `Admin`/`Member` users with password `password` (`DatabaseSeeder.php:32,47`); `user:create-admin` prints the password to the console.
- **M4 — No 2FA** (while README implies it).
- **M5 — SSRF/abuse surface:** `LinkPreviewController` only resolves *internal* IDs (good) but is unauthenticated and un-throttled beyond the `api` throttle; `Mojang lookup` is public.
- **M6 — Public endpoints leak:** `/api/users/search` (web route) logs every query with a user-specific debug field (`is_ryo_search`) — leftover debug code; `/api/server-players`, `/api/servers`, `/api/forum-stats` unauthenticated (by design?).
- **M7 — Emergency maintenance disable via GET** (`/admin/maintenance/emergency-disable`) — state change on GET (CSRF-able if admin session; admin-gated).
- **M8 — Upload validation relies on `getMimeType()` + extension denylist**; avatars/covers stored on **public** disk via `store()` — need `image|mimes|max` validation confirmation in `ProfileUpdateRequest` (UV). Attachment storage is private (good).

### Low / Informational
- L1 `APP_DEBUG` default false (good) but `Handler` custom behavior UV. L2 `AdvancedLoggingMiddleware` disabled → less forensic data. L3 Passwords hashed (`'password' => 'hashed'` cast, bcrypt) ✔. L4 CSRF middleware active on `web` group ✔; `ipn` route must be CSRF-excluded (check `VerifyCsrfToken $except`; UV). L5 Eloquent/bound params used almost everywhere; raw SQL found uses bindings or constants (`whereRaw(... ?)`), **no SQL injection confirmed**; one concat: `Cs16PluginRepository.php:642 DB::raw("SUM($roundsColumn)…")` — column name source needs check (likely from schema introspection). L6 `.idea/sshConfigs.xml` in `public/` (could expose server host info). L7 No security headers (CSP/HSTS) middleware found. L8 `Policies/` exist for 6 models — decent; many controllers use inline `Gate::authorize`.

---

## 9. Performance & scalability findings

- **P1 (High):** license HTTP call on every uncached request (see H2) — worst single performance hazard.
- **P2:** `OptimizeResponse` global middleware (content unreviewed) and `HandleSPARequests` on every request; `UpdateLastSeen` writes `users.last_seen` on each request unless throttled (UV) → write amplification.
- **P3:** N+1/loop queries in model accessors: `User::getLoginStreakXpAttribute` runs up to 10 `exists()` queries; `getLikesReceivedXpAttribute` loads **all posts** (`->get()->sum`) per call; `calculated_xp` calls all of these. Cheap per user, costly in lists/recalc.
- **P4:** `AdvancedLoggingMiddleware` was disabled by the author for performance, confirming known hot spots.
- **P5:** file cache + sync queue + file sessions → fine for <500 concurrent, poor beyond; Redis path not packaged. `CACHE_DRIVER=file` also stores the *license cache*.
- **P6:** `server_stats` unbounded growth (§6). Correlated `MAX(queried_at)` subqueries on that table rely on an index (`server_id, queried_at` — UV).
- **P7:** Scheduler runs `PingServersJob` synchronously every minute ("avoids queue worker"): N servers × up to 6 port attempts × 7 s timeouts in `SourceDriver` can exceed 60 s and overlap-lock (`withoutOverlapping`) ⇒ stale stats. Scale limit ≈ tens of servers.
- **P8:** Frontend: compiled bundle one JS + one CSS via Vite (good); heavy inline Alpine + SPA router hack; no image optimization pipeline beyond webp assets.
- **Maintainability:** god classes (`User` 1,334, `AdminController` 1,111, several 500+ line services); business logic in controllers/models; leftover backups; Romanian docs; no static analysis config (Pint in dev deps, no `pint.json`/PHPStan).
- **Tests:** 8 files / ~24 tests — **all Laravel Breeze defaults**. Zero coverage of forum, XP, permissions, servers, payments, licensing. Effective coverage ≈ 0 for product logic.

---

## 10. Product maturity scores (evidence-based, 1–10)

| Area | Score | Why |
|---|---|---|
| Feature completeness | **7** | Broad, coherent forum+social+gaming+monetization surface; gaps: tags, reports, search quality, 2FA, API, i18n, themes |
| Architecture | **4** | Standard Laravel but monolithic god classes, dual permission systems, cross-DB integrations hard-wired to specific plugins, config with prod defaults |
| Code quality | **4** | Readable, consistent Eloquent use, policies exist; but backups, debug code, duplicated migrations, duplicate services (`Services/SidebarManager.php` **and** `Services/Sidebar/SidebarManager.php`), disabled features |
| Security | **3** | Good basics (CSRF, hashing, policies, encrypted creds) offset by C1–C3 and unverified XSS surface, license-server leakage |
| Performance | **4** | Works for a single-community scale; known hot spots; sync everything |
| User experience | **6** (UV) | Rich UI, SPA feel, PWA; judged from templates only — not rendered |
| Administration experience | **7** | Very broad admin (RCON console, groups, levels, achievements, widgets, logs) — the most "product-like" part |
| Installation experience | **2** | Manual `composer`/`npm`/artisan steps in Romanian docs; no web installer, no requirements check, `.env.example` absent from snapshot |
| Documentation | **3** | README/INSTALARE exist but Romanian, branded LastCS, claim features that don't exist (2FA, "REST API documented"); no admin or developer docs |
| Production readiness | **3** | Runs a real site (evidence of production tuning) but ships test routes, mock license endpoints, hard-coded secrets, no tests |
| Self-hosted commercialization readiness | **2** | See §11 |
| **Overall product maturity** | **3.5** | A mature *site*, an immature *product* |

---

## 11. Self-hosted commercialization readiness

### What exists
- Licensing client: `LicenseService`, `LicenseValidationMiddleware`, `license:check` command (hourly), admin page `Admin/LicenseController` + `admin/license/index.blade.php`, `setup_license.sh`.
- A standalone flat-file license server (`xodo-license-api/`): create/revoke/validate/register/stats, CLI, JSON DB with encryption helper.
- `prepare-for-sale.sh` (strips logs, cache, uploads, `vendor`, `node_modules`, zips) and `create_backup.sh` / `restore_system.sh` / `optimize-performance.sh`.
- `VANZARE.md` — a one-time-sale checklist (suggested €150–800 perpetual-style licences).

### Why it is not usable as-is (all confirmed in code)
1. **URL mismatch bugs:** client constant `https://lastcs.ro/xodo-license-api/validate` **and** appends `/validate` again (`LicenseService.php:14,63` ⇒ `…/validate/validate`); `config/app.php:74` default is a *different* URL (`https://xodo.ro/api/license`). Three different license endpoints across code/config/docs.
2. **Client sends `platform: 'elitegames'` and a signature `HMAC(domain+key+time, key)`** but the server never verifies it (`LicenseApiController` has no signature check).
3. **Fail-closed w/ no grace period, no offline token, no caching of failures** (H2). Violates your own requirement that customers *not* need permanent connectivity.
4. **No cryptographic design:** no signed license file (e.g., Ed25519), no embedded public key, no expiry token — so nothing can be verified offline, and nothing can be enforced against a determined customer (source is PHP).
5. **No version management:** no `config('app.version')` default, no changelog, no release artifacts, no update channel, no DB-upgrade runner, no rollback.
6. **No installer**, no env wizard, no system-requirements check, no queue/cron guided setup, no seeded demo/first-admin wizard (default seeder passwords = `password`).
7. **Product identity** hard-coded: LastCS / EliteGames / xodo.ro / lastcs.ro in 70+ files, PayPal receiver, Plan DB defaults.
8. **No customer management** (portal, invoices, seat/domain moves) beyond a JSON file; **no telemetry/error reporting** option; **no support tooling**.
9. Security issues C1–C3 would ship to every buyer.

### What must be built (trustworthy self-hosting design principles)
- **Offline-first signed licenses:** vendor signs `{customer, domains[], tier, issued, support_until, updates_until, features}` with a private key; app embeds only the **public key** and validates locally. *Never* take the site down: on expiry/invalid license degrade gracefully (banner, disable updates/support features), but **the community keeps running**. Phone-home only optional (activation/refresh), with ≥30-day grace and cached last-good token.
- Perpetual-use + annual **updates/support entitlement** (see §15) fits this and removes the "kill switch" trust problem.
- Installer (web wizard + `php artisan echo:install`), preflight checks, `.env` generation, queue/cron/Redis guidance, first-admin creation, sample content.
- Versioned releases (semver), signed zip artifacts, `echo:update` (backup → maintenance → migrate → cache → health check → rollback), DB migration baseline squash, changelog.
- De-brand: product name/config constants, i18n scaffolding, theming tokens, removal of vendor-specific defaults.
- Support kit: diagnostics command (`echo:doctor`), redacted log bundle, docs site.

---

## 12. Confirmed product strengths (verified in code)

1. **Game-server layer across 6 game types** with unified driver interface, history, charts, widgets — most forum software has nothing here (`Services/ServerQuery/*`, `Console/Kernel.php`).
2. **SourceBans bridge + unban-appeal workflow** tied to Steam identity — unusual, directly useful to CS/Source communities (`Services/Sourcebans`, `AppealController`).
3. **Native RCON admin console in the browser** (`RconService`, `ServerManagementController`).
4. **Deep stats ingestion** from CS 1.6/CS2 plugin DBs and Minecraft Plan, plus Steam/Minecraft account linking (`Cs16PluginRepository`, `PlanDatabaseService`, `MinecraftAccountLinkingService`).
5. **Gamification stack**: XP with per-group/individual/weekend multipliers, levels, multi-criterion achievements, badges, cosmetics — all admin-editable.
6. **Monetization built in**: subscription plans → perks → groups, gifting, expiry lifecycle, supporter styling.
7. **Granular group permissions** with per-group content limits, custom CSS/legend, attachment rules.
8. **Admin breadth**: audit log, mail log, maintenance mode, widget manager, URL shortener, XenForo migrator.
9. Real-world battle-tested feel (performance indexes, disabled logging for speed, bug-fix migrations).

**Not strengths (don't market):** "forum", "real-time chat" (HTTP), "REST API", "2FA", "themes", reputation, Pterodactyl.

---

## 13. Missing functionality & critical blockers

**Blockers before taking money (must-fix):**
1. Remove/rotate all embedded secrets and hard-coded identities (C1, C2, PayPal receiver).
2. Delete `routes/test.php` loading, debug routes, `public/*.html` tests, `.idea`, `.bak/.backup`, `testss/`, license server from `public/`.
3. Replace licensing with offline-signed licenses + graceful degradation (§11).
4. Fresh-install test on empty DB; squash migrations; ship `.env.example`; installer.
5. XSS/permission/upload penetration review and automated tests for those paths.
6. Product name/brand unification (Echo vs LastCS vs EliteGames).
7. English docs; license text/EULA; privacy/telemetry statement.
8. Real test suite for core flows (auth, posting, permissions, XP, subscription IPN, server query with fakes).

**Missing features that buyers expect:** content reporting, tags, search quality, 2FA, i18n, public API + docs, webhooks (Discord especially), Stripe/modern payments, email digests, theme/branding config, plugin hooks.

---

## 14. Recommended development priorities

1. **Stabilize & de-risk (2–4 wks):** items 1–2 in §13; fresh-install pipeline; basic CI (Pint, PHPStan level 3–5, PHPUnit).
2. **Productization (4–6 wks):** rename/brand constants, installer + doctor, signed offline licensing, update/rollback tool, English docs.
3. **Hardening (2–3 wks):** XSS test corpus + HTML purifier on BBCode output, RCON allow-list/audit, 2FA (TOTP), rate limits, security headers, Redis/queue defaults, `server_stats` retention.
4. **Core test coverage (ongoing):** permissions matrix, XP ledger, IPN, drivers.
5. **Differentiators (after launch-ready):** Discord bot/webhooks, Stripe, XP ledger + leaderboards, plugin-agnostic stats adapters (pluggable "game stat providers"), Pterodactyl panel actions, achievement criteria UI parity, themes.
6. **Defer:** websocket chat, multi-tenant, marketplace.

---

## 15. Commercial licensing recommendations

Grounded in actual product value (a niche, un-hardened v0):

- **Model:** **perpetual-use license per production domain + annual "updates & support" subscription.** The community never goes dark if a customer lapses (trust), while you monetize updates, security patches, support. This best matches self-hosted buyers and the "no mandatory phone-home" requirement.
- **Tiers (illustrative, test with early adopters):**
  - *Community* — 1 production domain, 1 staging; updates 12 months; email support (best-effort). Anchor roughly **€149–199 first year, ~50% renewal**.
  - *Network* — up to 3 domains, priority support, early access — **~€349–449**.
  - *Agency/Enterprise* — unlimited domains for one organization, white-label, SLA, custom integrations — quote-based (**€1,200+**).
- **Early-adopter:** 40–50% off first-year for the first ~25 customers *in exchange for* feedback and a case study; lock renewal price for 3 years.
- **Updates entitlement:** each release carries a build date; license carries `updates_until`; builds after that date won't install via the updater, but **already-installed code keeps running**.
- **Add-ons (after core is stable):** premium game-stat adapters (CS2 / FiveM / Rust), Discord suite, advanced analytics, hosted-update/backup service, paid installation/migration (XenForo → Echo).
- **Do not** price at the old `VANZARE.md` €150–800 perpetual-and-done range without an update/support component; it's unsustainable.
- **Minimum operational requirements before first paying customer:** signed-license generator + customer record store; payment + invoicing with VAT (Blipmade Ltd.); EULA; refund policy; support inbox + SLA; docs site; update server (static release feed is enough); security-contact page. Without these, early adopters should be pilot/free.

---

## 16. Product positioning recommendations

- **What Echo is (verified):** a *community platform for game-server communities*: forum + social + gamification + live server monitoring + admin tooling, with SourceBans/RCON/stat-plugin integrations.
- **Best customer:** CS 1.6/CS2/Source and Minecraft/FiveM/SA-MP community owners who currently juggle XenForo/phpBB + SourceBans + a stats plugin + Discord, and want one self-hosted site they fully own.
- **Message:** *"One place for your players and your servers."* Own your data, no SaaS lock-in, bring your SourceBans and stats, keep running even if the license lapses.
- **Advertise now (after hardening):** server monitoring, SourceBans appeals, RCON console, XP/achievements/cosmetics, subscriptions, group permissions, XenForo import.
- **Do not advertise:** real-time chat, REST API, 2FA, themes/plugins, reputation, Pterodactyl, "multi-community".
- **Near-term differentiators:** pluggable stat adapters, Discord integration, public server directory/listing, XP ledger/leaderboards, "player ↔ account" identity layer (Steam/MC/FiveM).

---

## 17. Three brand & website design directions

Constraint: present Echo as a standalone **software product**, not the forum. Core idea shared by all: an *echo* — a signal sent out and returned (ping → response; post → reaction; server → status).

### A) "Signal Ledger" — technical editorial
- **Identity:** the magazine-of-a-systems-engineer. Dense, confident, monochrome grid; data treated as typography.
- **Palette:** bone `#EDEAE3`, ink `#0E0F10`, one signal color: phosphor green `#3DFF9A`; secondary hairlines `#2A2D2F`.
- **Type:** headings in a high-contrast serif (e.g., *Fraunces/Editorial New*), body in a grotesk (*Inter Tight*), data in mono (*JetBrains Mono*). Oversized numerals.
- **Hero:** a full-bleed page of live-looking *ping log lines* typeset like a printed ledger; one line highlights and "answers" itself (response time in ms) beside the headline "Your players. Your servers. One signal."
- **Signature element:** the *ledger rule* — every section header is a measured timeline tick with real latency numbers; XP shown as ledger entries.
- **Animation:** scroll scrubs a log feed; numbers count to real ranges; minimal easing, no parallax gimmicks.
- **Product showcase:** cropped, annotated screenshots of the server dashboard, RCON console, and appeal flow set like editorial figures with callouts ("Figure 3 — Appeal reaches SourceBans in one click").

### B) "Resonance" — generative 3D / sonic geometry
- **Identity:** dark, cinematic, WebGL. Concentric ripples as the product's metaphor.
- **Palette:** near-black `#07080C`, ultraviolet `#6B4CFF`, ice `#9FE7FF`, warm amber `#FFB45C` for "alerts".
- **Type:** *Satoshi/General Sans* display, *IBM Plex Mono* detail.
- **Hero:** a 3D scene of server nodes (6 game types = 6 distinct geometries) emitting ripples; user avatars orbit as particles; cursor sends a pulse that nodes echo back.
- **Signature:** the **echo pulse** — click anywhere to emit a ripple that triggers real-feeling responses across the page (server cards flicker "online", XP bar ticks).
- **Animation:** shader-based ripples, scroll-linked camera dolly through "forum → server → admin".
- **Showcase:** interface panels float as glass planes on the ripples; interactive mini-demo of the XP/level-up toast.

### C) "Operator" — interactive product demo / console-first
- **Identity:** the website *is* a live console. Software-for-operators feel (Linear/Raycast energy), warm and fast.
- **Palette:** graphite `#141517`, paper `#F6F5F2`, accent orange `#FF5B2E`, status greens/reds only for data.
- **Type:** *Geist Sans/Mono*; command-palette aesthetics.
- **Hero:** a working fake console: visitor types `status`, `restart round`, `appeal 142 approve`; the page responds with realistic output and the real product UI behind it animates (server card, ban list, appeal thread).
- **Signature:** the **command bar** that navigates the entire site and triggers feature demos.
- **Animation:** snappy micro-interactions, typewriter output, restrained transitions.
- **Showcase:** guided tour using real screens, each feature = one command ("`xp --multiplier 2x --weekend`").

---

## 18. Recommended overall direction

**Choose C) "Operator", seasoned with A's editorial data typography.**
Why: Echo's *verified* strength is **operating a community and its servers** — RCON console, server monitoring, SourceBans appeals, admin tooling. An interactive console-first site demonstrates exactly the features that justify a license and filters for the right buyer (server owners, not forum browsers). It also avoids overpromising: every demo command maps to something that already exists. Direction B is the most "award-bait" but risks style over substance for a product with a small, practical audience; revisit B for a hero scene once the product is hardened. Hold off on any website work until the licensing/installer story is real — the site must not promise what §13 says is missing.

---

## Addendum — runtime check (2026-12-09, local copy at `C:\Users\stefan\Documents\echo-run`)

The app was run locally on PHP 8.4 (Herd), MySQL 8.0 (Docker) and a fresh Vite build. The original folder was not touched. **A fresh install does not work out of the box.** To get it running I had to make these fixes in the copy:

1. `config/database.php`: `sql_mode` contains `NO_AUTO_CREATE_USER`, which MySQL 8 rejects, so the app cannot connect at all.
2. Migrations dated 2023/2024 alter `achievements`/`servers` before those tables exist, so they had to be reordered.
3. `add_cs16_plugin_fields_to_servers` duplicates `2025_09_30_…add_cs16_database_fields…` (same columns twice).
4. `rename_badge_image_to_icon_in_levels_table` renames a column that `create_levels_table` never creates.
5. Duplicate `create` migrations for `notifications`, `settings` and `mail_logs` fail with "table already exists".
6. `add_type_to_forums_table` runs an `UPDATE … EXISTS (SELECT … FROM forums)` that MySQL rejects (error 1093).
7. `create_attachments_table` adds a duplicate index on top of the one `morphs()` already creates.
8. Laravel 10 column changes need `doctrine/dbal`, which is missing from `composer.json`.
9. `DefaultGroupsSeeder` merges `config('permissions.general')` and `permissions.user_management`, which don't exist, so seeding crashes.
10. `php artisan serve` fails on Windows/PHP 8.4, so I used the PHP built-in server instead.

**Result after those fixes:** the home page, forums, topics, members, servers, stats, plans, cosmetics, profiles, conversations, notifications, search and almost all admin pages return 200.

**Still broken on a fresh install:**
- `/dashboard` and `/admin/notifications` fail because the `site_notifications` table has no migration.
- `/admin/attachments` fails because the `admin.attachments.index` view is missing.
- `/admin/mail-logs` fails because the `admin.layouts.app` layout is missing.
- The seeded admin is unverified, so it gets redirected to `/verify-email`.

**Distribution issues seen at runtime:**
- The layout loads a **Font Awesome Pro kit** (`kit-pro.fontawesome.com`), which is a paid licence and cannot be redistributed to buyers.
- It loads fonts from a third-party domain (`yumly.me`).
- It uses toastr from cdnjs.
- The page title and branding still say "LastCS"/"EliteGames".
- `composer install` reports 89 security advisories across 18 packages, because the lock file is outdated.

## Appendix — key file references

`app/Services/LicenseService.php:14,40-45,63` · `app/Http/Middleware/LicenseValidationMiddleware.php` · `app/Http/Kernel.php:41,43,80` · `app/Http/Controllers/Api/LicenseApiController.php` · `config/app.php:72-75` · `config/plan.php:14-20` · `routes/web.php:7,249-283,414,551` · `routes/test.php` · `routes/api.php` (debug/auth, license, plan) · `app/Http/Controllers/PayPalController.php:20-60,90-110` · `app/Services/BbcodeService.php:108-160,190-240` · `resources/views/components/bbcode/render.blade.php:1` · `app/Models/User.php:196-260,690-800,925-945,993-1033` · `config/xp.php` · `app/Services/AchievementService.php:299-326` · `app/Services/ServerQuery/QueryManager.php` · `app/Services/RconService.php` · `app/Console/Kernel.php` · `config/cors.php:22` · `database/seeders/DatabaseSeeder.php:32,47` · `public/api/*`, `xodo-license-api/*` · `prepare-for-sale.sh`, `VANZARE.md`, `INSTALARE.md`.
