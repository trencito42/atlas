# Echo: Modular Architecture Plan

**Status:** discovery and design only. No application code was changed to produce this document.
**Inputs:** `ECHO_PROJECT_AUDIT.md`, a fresh read of the source in `C:\Users\stefan\Documents\echo\app`, and runtime observations from the local copy in `C:\Users\stefan\Documents\echo-run` (the only place anything was run).
**Date:** 2026-12-09

---

## 0. Short answers first

| Question | Answer | Evidence |
|---|---|---|
| Is there a plugin/module manager? | **No.** Every feature is wired directly in `routes/web.php`, `app/Http/Kernel.php`, `EventServiceProvider`, `Console/Kernel.php` and the Blade layouts. Nothing can be switched off. | No `module`/`plugin` concept anywhere in `app/` or `config/` (only game-plugin DB readers such as `Cs16PluginRepository`). |
| Is there a theme system or theme editor? | **No.** The UI is a single hard-coded dark theme (`<body class="… theme-dark">`). Earlier per-user theme columns were **dropped** by two migrations. There are **2,828** hard-coded Tailwind colour utilities (`bg-zinc-*`, `text-orange-*`, `border-zinc-*`) across the Blade views. | `resources/views/layouts/app.blade.php:197-214`, `…2025_09_19_000001_drop_theme_customization_columns…`, `…2025_09_20_000001_drop_theme_customization_columns…` |
| Anything reusable? | Three small pieces: the **sidebar widget registry** (`App\Services\SidebarManager::register/deregister`), the **key/value `settings` table** + `setting()` helper (`app/helpers.php`), and the **group permission** system. All three are useful seeds for the module kernel. | `app/Services/SidebarManager.php`, `app/helpers.php` |
| How coupled is it? | **Highly.** `User.php` (1,334 lines) has relations to 9 of 12 feature areas. Forum controllers call gamification code directly. Subscriptions write into gamification. Layouts and profile pages hard-link routes of every feature. Details in §1. | §1 |
| Is the "build everything" prompt doable in one go? | **No.** It is realistically **6–9 months of focused work for one experienced Laravel developer**. It has to be done in phases, each ending with a working, tested app. §11 gives the sequence. | §11, §12 |

---

## 1. Current coupling analysis

### 1.1 Method
1. A static cross-reference scan (a scratch script, not part of the repo). For every PHP/JS/Blade file it decides which feature owns the file, then counts references to symbols owned by *other* features.
2. Targeted reading of every hit that looked structural: direct calls, relations, routes in layouts, listeners.

The scan is heuristic: name matching produces some false positives. It is backed by the specific evidence below.

### 1.2 Feature-to-feature dependency matrix (files in A that reference B)

```
Forum         → Identity(11) Social(12) Servers(10) Gamification(6) Notify(4) Steam(2) GameStats(2) Subscriptions(1)
Social        → Forum(12) Identity(7) Notify(4) Gamification(1)
Gamification  → Forum(7) Social(4) Identity(2) Steam(2) Subscriptions(2) Servers(1)
Servers       → Forum(6) Steam(5) SourceBans(4) Social(3) Gamification(3) GameStats(2) Notify(1)
SourceBans    → Steam(7) Servers(5) Social(2) Notify(1)
GameStats     → Servers(4) Identity(4) Subscriptions(3) Gamification(2) Steam(2)
Subscriptions → Identity(7) Gamification(4) Servers(4) Notify(2) Social(1)
RCON          → Servers(2)
Shared/layout → Forum(48) Servers(40) Social(27) Gamification(21) Identity(15) Notify(10) Steam(6) Subscriptions(6) GameStats(4)
```

**Hub files** (each references 5–9 feature areas):

| File | Features referenced |
|---|---|
| `app/Models/User.php` | 9: Forum, Identity, Notify, Gamification, Social, Servers, GameStats, Steam, Subscriptions |
| `routes/web.php` | 9 |
| `resources/views/profile/public.blade.php` | 7 |
| `resources/views/layouts/navigation.blade.php` | 6, including hard-coded `route('servers.index')`, `route('subscriptions.plans')`, `route('admin.achievements.index')`, `route('appeals.admin.index')`, and others |
| `resources/views/profile/edit.blade.php` | 6 |
| `app/Http/Controllers/ProfilePublicController.php` | 5: Servers, SourceBans, GameStats, Steam, Social |
| `resources/views/dashboard.blade.php`, `topics/show.blade.php`, `admin/partials/navigation.blade.php` | 5 each |

### 1.3 Concrete hidden dependencies (each verified in code)

| # | Dependency | Where | Why it matters |
|---|---|---|---|
| D1 | **Forum → Gamification (hard calls).** Controllers call `$user->addActivityXp(...)` then `$user->assignLevel()` inline. | `PostController.php:121-122`, `TopicController.php:203-204`, `PostLikeController.php:36-41,60-65`, `StatusUpdateController.php:57-58,111-115,144-147,303-307,349-352` | Disabling gamification would break posting. These calls must become domain events. |
| D2 | **XP bug found while tracing D1.** `User::addActivityXp()` begins `if ($rawDelta <= 0) return;`, so every *negative* delta (unlike, un-like a status) is silently ignored. Like → unlike → like repeats the +1/+2 award, so **XP can be farmed** (throttle is 60/min). Deleting posts or topics never removes XP either. | `Models/User.php:924-938` | This is a bug, not just coupling. A ledger fixes it (§4.4). |
| D3 | **Gamification → Forum/Social (reads).** The achievement evaluator queries `posts`, `topics`, `likes`, `likesGiven`, `followers`, `following`, `statuses`, `chatMessages`, `servers`, `groups` straight off the user. | `Services/AchievementService.php:46-290` | Gamification needs metrics *provided by* other modules, not direct queries into their tables. |
| D4 | **Subscriptions → Gamification and Identity (writes).** `User::subscribeToPlan` adds the user to a group, attaches a **badge**, and sets `individual_xp_multiplier`. | `Models/User.php:1030-1045` (removal logic ~1070) | A circular dependency: gamification reads supporter groups for multipliers (`User::xpMultiplier`, `groups.xp_multiplier`). |
| D5 | **Forum ↔ Servers (schema).** `forums.server_id` links a forum to a game server; forum views render server widgets. `ServerForumsSeeder` creates server forums. | migration `…192841_add_server_id_to_forums_table`, `forums/index.blade.php`, `forums/show.blade.php`, `widgets/server_players*.blade.php` | The core forum table carries a column owned by an optional module. |
| D6 | **Core auth event → optional modules.** The `Login` event triggers `CheckSourcebansOnLogin` (SourceBans), `CheckAutoAchievementsOnLogin` (Gamification) and `SyncGroupsFromRolesOnLogin` (Identity). | `Providers/EventServiceProvider.php` | Listeners must be registered by the module that owns them. |
| D7 | **Two authorization systems.** Spatie roles (`role:Admin`, `role:Admin|Moderator` on routes) **and** custom groups (`group.permission`, `hasGroupPermission`, Gates). A login listener copies roles into groups. | `Http/Kernel.php` aliases, `AuthServiceProvider.php:18-65`, `Listeners/SyncGroupsFromRolesOnLogin.php` | Modules need one place to declare permissions. Today there are two. |
| D8 | **User model as god object.** It holds relations to `Achievement, Badge, Cosmetic, Level, ServerPresence, StatusUpdate, StatusUpdateLike, UserSubscription, SubscriptionTransaction, Conversation, Message, Post, PostLike, Topic, Attachment, Group, UserLogin`, plus XP math, subscription lifecycle, supporter logic, Minecraft/Steam fields and styled names. | `Models/User.php` | Every module touches it. It has to be thinned using dynamic relations (§3.6). |
| D9 | **`users` table as a dumping ground.** Columns for Steam, Minecraft, XP (`base_xp`, `total_xp`, multiplier ×3), notification prefs (~12), feed prefs, site ban, permissions JSON, member title, favourite badge, reputation. | ~20 `alter_users` migrations | Module data lives in a core table. Plan: leave existing columns in place, but new module data goes into module-owned tables (§9). |
| D10 | **Navigation and profile hard-link routes.** Main nav, admin nav, dashboard and profile call `route('…')` for optional features. If a route isn't registered, `route()` throws and the page 500s. | `layouts/navigation.blade.php`, `admin/partials/navigation.blade.php`, `profile/public.blade.php` | A navigation registry and profile "slots" are required before *any* module can be disabled. |
| D11 | **Admin nav already has dead links.** `admin.logs`, `admin.chat.index`, `admin.notifications.send`, `admin.posts.index` and `admin.topics.index` are referenced in `admin/partials/navigation.blade.php` but **don't exist** (checked against `route:list` in the local copy: 334 routes). | `admin/partials/navigation.blade.php` | Evidence that the admin UI already drifts from the routes. A registry prevents this. |
| D12 | **Scheduler is global.** Server ping, player detection, cache refresh, subscriptions and license checks are all in one `Console/Kernel.php`. | `app/Console/Kernel.php` | Modules must contribute their own schedule entries. |
| D13 | **Group "custom CSS" is raw HTML.** `Group::getStyledNameAttribute` concatenates `css_prefix` + name + `css_suffix` **unescaped**, rendered with `{!! !!}` across the site. | `Models/Group.php:66-76`, `components/user-link.blade.php`, `group-legend.blade.php` | It is the only "theming" in the app, and it's a stored-XSS vector for anyone who can edit groups. It must be replaced by token-based badge styling (§7). |
| D14 | **Two settings schemas.** `create_settings_table` exists twice with different columns (`key/value` vs `key/value/group/type`). Which one is live depends on migration order. | `…170350_create_settings_table`, `…000003_create_settings_table` | The module kernel will lean on settings, so this needs one canonical schema first. |
| D15 | **Missing pieces at runtime.** There is no migration for `site_notifications` (breaks `/dashboard` and admin notifications), the `admin.attachments.index` view is missing, and the `admin.layouts.app` layout is missing. | runtime log, local copy | Must be fixed during stabilization (Phase 1). |

### 1.4 Per-feature inventory (what a module would have to carry)

| Feature | Models | Controllers | Services / Jobs / Commands | Routes (prefix) | Listeners / Schedule | Tables | Views / JS | Depends on |
|---|---|---|---|---|---|---|---|---|
| **Forum** | Forum, Topic, Post, PostLike, Draft, Attachment | Forum, Topic, Post, PostLike, BestAnswer, Draft, Attachment, Search, SimilarTopics, Mention, Bbcode, Api/ForumStats, Api/LinkPreview | BbcodeService, ContentFilterService | `/forums`, `/topics`, `/posts`, `/drafts`, `/attachments`, `/search`, `/bbcode` | none (it *fires* `UserActivityEvent`) | forums, topics, posts, post_likes, drafts, attachments, best-answer/follow cols | forums/*, topics/*, posts/*, components/bbcode, draft-autosave.js, post-anchor-handler.js, attachment-manager.js | Identity, Notifications; **Gamification (D1)**, **Servers (D5)** |
| **Identity** | User, Group, UserGroup, UserLogin, AuditLog | Auth/*, Profile, ProfilePublic, Members, Group, Ban, Admin(users) | AuditLogger, UserObserver | `/login`…, `/profile`, `/members`, `/groups` | SyncGroupsFromRoles | users, groups, group_user, Spatie tables, user_logins, audit_logs | auth/*, profile/*, members/* | everything hangs off User (D8) |
| **Notifications** | Notification, SiteNotification | Notification, Admin/AdminNotification, Api/Notification | BroadcastNotification listener, NotificationReceived event | `/notifications` | NotificationSent → broadcast | notifications, (site_notifications: no migration) | notifications/*, notifications-live.js | Identity |
| **Gamification** | Level, Achievement, AchievementCriterion, Badge, Cosmetic | Admin/Level, Admin/Achievement, Admin/Badge, Admin/CosmeticAdmin, Cosmetic, Reputation | AchievementService, XpMultiplierService; cmds `xp:recalculate`, `achievements:sync/seed`, `RemoveUserBadge` | `/cosmetics`, `/admin/levels`, `/admin/achievements`, `/admin/badges`, `/admin/cosmetics` | CheckAutoAchievements(+OnLogin) | levels, achievements, achievement_criteria, user_achievements, badges, user_badge, cosmetics*, users.(base_xp,total_xp,level_id,…) | admin/levels, admin/achievements, cosmetics/* | Forum, Social (D3); Subscriptions (D4) |
| **Social** | StatusUpdate(+Reply,+Like,+ReplyLike), Conversation, Message, ChatMessage, ChatRoom, ChatRoomParticipant, ChatMessageLike | StatusUpdate, Conversation, Chat, Follow, Following, Feed, Dashboard, Admin/ChatRoom | ConversationPolicy | `/status`, `/conversations`, `/chat`, `/following`, `/users/{u}/follow` | none | status_* (4), conversations, messages, conversation_participants, chat_* (4), follows | conversations/*, feed/*, following/*, components/chat-box | Forum (feed), Gamification (D1), Notifications |
| **Game Servers** | Server, ServerStat, ServerPresence | Server, Api/ServerApi, Api/ServerPlayers, Admin(servers), Home (widgets) | ServerQuery/* (6 drivers), PingServersJob, DetectServerPlayers; cmds `PingServers`, `servers:detect-players`, `server:refresh-players-cache`, `TestServerValidation` | `/servers`, `/api/servers`, `/api/server-players` | schedule: ping 1m, detect 2m, cache 5m | servers, server_stats, server_presence, user_server_sessions | servers/*, widgets/server_*, playing-server | Steam (presence), Forum (D5) |
| **RCON** | (fields on `servers`) | Admin/ServerManagement | RconService; PterodactylService (**unused**) | `/admin/servers/{s}/console …` (12 routes) | none | servers.rcon_* | admin/servers/console | Game Servers |
| **SourceBans** | Sourcebans/{Admin,Ban,SbServer,BaseModel}, UnbanAppeal | Appeal | SourcebansRepository, SourcebansServiceProvider, `SeedBanBypassPermissions` | `/appeals`, `/admin/appeals` | CheckSourcebansOnLogin | unban_appeals, servers.sb_* | appeals/*, ban-status-badge | Steam, Game Servers |
| **Game stats** | (external DBs) | ProfilePublic (MC stats), Api/MinecraftLink, Server (stats) | Cs16PluginRepository, Cs2PluginRepository, Plan/PlanDatabaseService, Plan/MinecraftPlanService, MinecraftAccountLinkingService; cmd `TestPlanIntegration` | `/api/minecraft/*`, `/api/plan/player/{uuid}`, `/profile/{u}/minecraft-stats` | none | servers.cs16_*, servers.cs2 cols, users.minecraft_* | servers/show, profile/public partials | Game Servers, Steam |
| **Steam** | (users.steam_*) | Auth/SteamController | SteamWebApiService, SteamIdConverter | `/auth/steam*` | SocialiteWasCalled | users.steam_* | login button, profile | Identity |
| **Subscriptions** | SubscriptionPlan, UserSubscription, SubscriptionTransaction | SubscriptionPlan, UserSubscription, PayPal, Admin/AdminSubscription | cmds `subscriptions:check-expirations`, `subscriptions:reapply-benefits`, `ApplyGiftSubscriptionPerks` | `/subscriptions/*` | schedule daily + 03:30 | subscription_* (3) | subscriptions/*, admin/subscriptions/* | Identity (groups), **Gamification (D4)** |
| **XenForo import** | — | — | `migrate:xenforo` | — | — | writes users/forums/topics/posts | emails/reset_imported_password | Forum, Identity |
| **Licensing** | — | Admin/License, Api/LicenseApi (**mock server in product**) | LicenseService, LicenseValidationMiddleware, `license:check` | `/api/license/*` | hourly | — | admin/license | (global middleware on every request) |
| **Admin shell** | Setting, SidebarWidget, MailLog, ShortenedUrl, AdvancedUserLog | AdminController (1,111 lines), Admin/{System, Maintenance, Sidebar, UrlShortener, MailLog, AdvancedLog, Attachment} | SidebarManager | `/admin/*` | mail listeners | settings, sidebar_widgets, mail_logs, shortened_urls, advanced_user_logs | admin/* | everything |

**Bottom line:** today's folders (`Services/Cs16Plugin`, `Services/Sourcebans`, `Services/ServerQuery`) look modular, but **namespaces are not modules**. The real wiring (routes, listeners, schedule, navigation, User relations, views) is centralized, and features call each other directly.

---

## 2. Proposed core platform

### 2.1 Principle
Core = everything a **plain community** needs to run, plus the **platform kernel** that modules plug into. The free/open edition is "Core only". Paid value lives in modules.

### 2.2 What belongs in Core (and why)

| Core area | Contents (from existing code) | Reason |
|---|---|---|
| **Kernel** (new) | Module registry, navigation registry, settings registry, permission registry, profile/dashboard slots, health checks, domain events | Everything else depends on it. |
| **Identity** | Users, auth, email verification, password reset, profiles (with extension slots), avatars/covers, groups as the **single** authorization model, ban/suspension, members directory, audit log | A community can't exist without it. |
| **Forum** | Forums/categories/subforums, topics, posts, likes, best answer, BBCode (hardened), drafts, attachments, search, mentions, similar topics, topic follow, basic moderation (lock/pin/move/delete), content filter | This is the free product's value and the main funnel. |
| **Private messaging** | Conversations, participants | Baseline expectation for any forum. Keeping it in core lets moderation and notifications stay simple. *(Judgement call: it could live in Social, but a free forum without PMs looks broken.)* |
| **Notifications** | Database notifications, preferences, admin announcements (+ the missing `site_notifications` migration), optional broadcast | Infrastructure that modules publish into. |
| **Admin shell** | Dashboard (widgets from modules), users, groups/permissions, forums, settings, maintenance, mail log, system health, update manager, license page, module manager, theme editor | The product's operating console. |
| **Theme engine** | Tokens, theme packages, editor (§7) | Every edition needs branding. |
| **Licensing client, installer, updater** | §5, §8, §10 | Platform infrastructure. |
| **Sidebar widgets, sitemap, PWA, URL shortener** | Existing | Small, generic and already decoupled enough. |

### 2.3 Optional (modules)
Game Servers, Server Administration (RCON), SourceBans, Game Statistics (adapters), Steam, Gamification, Social (status wall, chat rooms, user following, activity feed), Subscriptions, Migration Tools (XenForo). §4 has the boundaries.

### 2.4 Deliberately *not* in Core
- **Steam login.** Core auth stays email/password; Steam is a module that adds an auth provider. *Caveat:* a CS community without Steam login is unusual, so it should be in every gaming bundle.
- **XP fields on `users`.** They stay physically in the table (no destructive moves), but Core stops reading or writing them.
- **Advanced user logging** (`AdvancedLoggingMiddleware`, disabled for performance). It becomes part of a future "Analytics" module or gets dropped. It is not Core.

---

## 3. Module system design (first-party)

### 3.1 Build vs. adopt
- **`nwidart/laravel-modules`** gives folder scaffolding and a `modules_statuses.json` on/off file. It has **no** dependency graph with versions, no licence entitlements, no lifecycle hooks beyond basics, no data-preservation semantics and no health checks. We would end up writing those anyway.
- **Recommendation:** a **thin first-party kernel** (est. 1.5–2.5k lines + tests), using plain Laravel service providers. No runtime Composer: one PSR-4 entry `"Modules\\": "modules/"` added once to `composer.json`. A module is code shipped inside the release, and enabling it only changes state.

### 3.2 Layout
```
modules/
  GameServers/
    module.json
    src/GameServersServiceProvider.php   (extends Platform\Modules\ModuleProvider)
    src/Http/…  src/Models/…  src/Services/…  src/Jobs/…  src/Listeners/…
    database/migrations/…                (moved here, filenames unchanged, see §9.2)
    resources/views/…  resources/js/…  resources/lang/…
    routes/web.php  routes/admin.php  routes/api.php
    config/game-servers.php
    tests/
```

### 3.3 Manifest (`module.json`)
```json
{
  "id": "gaming.servers",
  "name": "Game Servers",
  "description": "Live status, history and player presence for your game servers.",
  "version": "1.0.0",
  "author": "Blipmade Ltd.",
  "category": "gaming",
  "edition": "commercial",
  "provider": "Modules\\GameServers\\GameServersServiceProvider",
  "requires": { "platform": "^1.0", "php": ">=8.2" },
  "dependencies": { },
  "optional": { "integrations.steam": "^1.0" },
  "provides": ["server-query-driver"],
  "permissions": ["servers.view", "servers.manage"],
  "settings": "config/settings.schema.json",
  "migrations": "database/migrations",
  "schedule": true,
  "health": true,
  "uninstall": { "tables": ["servers", "server_stats", "server_presence", "user_server_sessions"], "shared": false }
}
```
- `id` is a stable dotted identifier that never changes. The display name can be rebranded.
- `version` uses SemVer. `requires.platform` is a Composer-style constraint checked by `composer/semver` (already in `vendor` via Composer itself; add it explicitly).
- `edition`: `core` | `free` | `commercial`. This drives licence checks (§8).

### 3.4 State and lifecycle

Table `platform_modules` (new, core):

| column | meaning |
|---|---|
| `id` (string, PK) | manifest id |
| `installed_version` | schema version applied |
| `state` | `discovered` → `installed` → `enabled` ⇄ `disabled` → `uninstalled`; `failed` |
| `settings` (json) | validated against the module's settings schema |
| `enabled_at`, `installed_at`, `last_error`, `last_health` (json) | diagnostics |

**Lifecycle operations (all via one `ModuleManager` service, used by CLI and admin):**

| Operation | Steps |
|---|---|
| **discover** | Scan `modules/*/module.json`, validate the manifest schema, and record new modules as `discovered`. Never auto-enable anything. |
| **install** | Check platform/php constraints → resolve dependencies (all installed and enabled) → check licence entitlement → run the module's migrations → seed defaults → `installed`. |
| **enable** | Re-check dependencies and licence → `enabled` → rebuild the **module cache** → clear the route/config/view caches → `queue:restart` → call the module's `onEnable()` hook. |
| **disable** | Refuse if an enabled module has a *hard* dependency on it (show which). → `disabled` → rebuild cache → clear caches → `queue:restart`. **No data touched.** |
| **update** | New code version present → run pending module migrations → `installed_version` = new. |
| **uninstall** | Only when disabled and no dependents. Shows an impact summary (tables, row counts) → offers an export → requires typing the module id → runs `down()` only for **module-owned** tables flagged `shared:false` → `uninstalled`. |
| **health** | The module's `health()` returns checks (e.g., "SourceBans DB reachable", "scheduler ran < 5 min ago"). Shown in the admin. |

### 3.5 Boot performance and caching
- The enabled-module list is compiled into **`bootstrap/cache/modules.php`** (like Laravel's package cache). Boot reads that file, **not the database**. This keeps `route:cache` and `config:cache` valid and avoids a DB query per request.
- `ModuleRegistry` registers **only enabled** module providers. A disabled module therefore registers **no** routes, listeners, schedule entries, nav items, permissions, Blade components or Livewire/Alpine assets.
- Queued jobs from a module that got disabled must self-check (`ModuleGuard::ensureEnabled('gaming.servers')` in the job's `middleware()`), so jobs already in the queue are released or dropped safely.

### 3.6 How modules register without coupling (the extension API)

| Need | Mechanism | Replaces |
|---|---|---|
| Routes | `$this->loadRoutesFrom()` inside the provider, under standard middleware groups (`web`, `admin`, `api`) | Central `routes/web.php` blocks |
| Navigation | `Nav::main()->add('servers', label:, route:, icon:, permission:, order:)`; `Nav::admin()->section('gaming')->add(...)` | Hard-coded `route()` in layouts (D10, D11) |
| Profile, dashboard, topic sidebars | **Slots:** `Slots::register('profile.tabs', MinecraftStatsTab::class)`; Blade `@slot('profile.tabs', ['user'=>$user])` renders nothing if empty | Hub views (D8, D10) |
| Permissions | `Permissions::register('servers.manage', group: 'Gaming', description:)` → shows in the group editor automatically | `config/permissions.php` monolith; Spatie+groups (D7) |
| Settings | JSON-schema → auto-rendered settings form, stored per module | Scattered `setting('pterodactyl_host')` etc. |
| Events (outbound) | Core fires **domain events**: `PostCreated`, `PostDeleted`, `TopicCreated`, `ContentLiked`, `ContentUnliked`, `UserLoggedIn`, `UserRegistered`, `ProfileCompleted` | Direct `addActivityXp` calls (D1) |
| Events (inbound) | Module provider calls `Event::listen(...)` | Central `EventServiceProvider` entries (D6) |
| Schedule | `ModuleProvider::schedule(Schedule $s)` is called by the console kernel for enabled modules only | Central `Console/Kernel.php` (D12) |
| User relations | `User::resolveRelationUsing('subscriptions', fn($u) => $u->hasMany(...))`, a built-in Laravel feature | God-object relations (D8) |
| Metrics for achievements | `Metrics::register('forum.posts_count', fn(User $u) => ...)`. Gamification evaluates criteria against *registered* metrics only, and its admin UI lists exactly those. | D3 + the 5-vs-14 criteria mismatch |
| Benefits for subscriptions | `Benefits::register('gamification.badge', GrantBadge::class)`. Subscriptions applies whatever benefit types are registered. | D4 cycle |
| Assets | Per-module Vite entry; the layout pulls `@moduleAssets` for enabled modules | Single global bundle |
| Server query drivers | `Drivers::extend('server-query', 'fivem', FiveMDriver::class)` | `QueryManager::driverFor` match statement |

**Rules for module authors:**
1. A module may import classes only from **Core** and from modules declared in `dependencies`.
2. An optional dependency may only be used through the registries above, never by `use`-ing its classes.
3. Enforced by an architecture test (Pest `arch()` or a simple PHPStan rule) in CI.

### 3.7 Dependencies and compatibility
- Resolution: topological sort, with **cycles rejected at discovery** and shown as a manifest error.
- Missing dependency: enabling is blocked, and the module manager names the missing module and offers to enable it as well if it's installed and licensed.
- Incompatible version (`requires.platform` or a dependency constraint not satisfied): the module stays `disabled` with `last_error = incompatible`. The platform keeps booting.
- A module whose provider throws on boot: caught by the registry, marked `failed`, logged and shown in the admin. **The site keeps running.**

---

## 4. Module map and boundaries

### 4.1 Proposed modules (grouped, not one per feature)

| Module id | Contents | Hard deps | Optional deps | Edition |
|---|---|---|---|---|
| `core` | §2 | — | — | core |
| `integrations.steam` | Steam login/link, profile sync, SteamID utils | core | — | free (as a funnel into the gaming modules) |
| `gaming.servers` | Servers CRUD, query drivers (Source/GoldSrc, Minecraft, SA-MP, RageMP, FiveM) as **adapters**, stats history + retention, presence, widgets, public servers API, server ↔ forum link | core | integrations.steam | commercial |
| `gaming.admin` | RCON console, map change, kick, say, restart, command allow-list, audit; **Pterodactyl adapter marked experimental and off** | gaming.servers | — | commercial |
| `gaming.sourcebans` | Ban checks on login, ban badges, appeals workflow, per-server SourceBans DBs | gaming.servers, integrations.steam | — | commercial |
| `gaming.stats` | Stat adapters: `cs16-amxx`, `cs2-plugin`, `minecraft-plan` (+ Minecraft account linking); player stat pages and profile tabs | gaming.servers | integrations.steam | commercial |
| `gamification` | XP **ledger**, levels, achievements (metric-driven), badges, cosmetics, leaderboards | core | — (consumes events and metrics from anyone) | commercial |
| `social` | Status wall, replies and likes, chat rooms, user following, activity feed | core | gamification (via events only) | commercial (or free; this is a pricing decision) |
| `monetization` | Plans, user subscriptions, transactions, gifting, expiry lifecycle, **payment provider abstraction** (PayPal IPN adapter now, Stripe later), benefit registry | core | gamification (provides badge and XP-boost benefits through the registry) | commercial |
| `tools.migration` | XenForo importer (later: phpBB, MyBB) | core | — | free (conversion funnel) |

**Why not split further:** RCON alone is too thin to sell or maintain as a separate product. CS 1.6, CS2 and Plan are adapters with identical lifecycles, so they belong inside one `gaming.stats` module with per-adapter enable switches in its settings. Splitting them would multiply manifests, migrations and licence SKUs for no benefit.

**Why not merge further:** SourceBans has its own users (banned players), its own workflow (appeals) and its own external DB. That makes it a distinct product line and a good upsell.

### 4.2 Dependency graph (target)

```mermaid
graph TD
  core[Core]
  steam[integrations.steam] --> core
  servers[gaming.servers] --> core
  servers -.optional.-> steam
  admin[gaming.admin / RCON] --> servers
  sb[gaming.sourcebans] --> servers
  sb --> steam
  stats[gaming.stats] --> servers
  stats -.optional.-> steam
  gam[gamification] --> core
  social[social] --> core
  money[monetization] --> core
  mig[tools.migration] --> core
  gam -. listens to events .-> core
  social -. emits events .-> core
  money -. benefit registry .-> core
```

### 4.3 Cycles today and how each is removed

| Cycle | Fix |
|---|---|
| Forum ↔ Gamification (D1/D3) | Forum emits `PostCreated/Deleted`, `ContentLiked/Unliked`. Gamification listens and writes ledger entries. Forum registers metrics (`forum.posts_count`, …). |
| Subscriptions ↔ Gamification (D4) | Gamification registers benefit types (badge, XP multiplier) in Core's benefit registry. Monetization applies benefits by type id. Neither imports the other. |
| Social ↔ Gamification | Same pattern as Forum: events out, metrics registered. |
| Forum ↔ Servers (D5) | Keep `forums.server_id` (no destructive change), but Core treats it as an opaque `context_ref`. Only `gaming.servers`, through a slot, renders server widgets or the "server forum" badge. When the module is disabled those forums behave as normal forums. |
| Core Login → SourceBans/Gamification (D6) | Listeners move into their modules. |
| Roles ↔ Groups (D7) | Groups become the single authorization model. `Admin`/`Moderator` route middleware maps to group permissions (`admin.access`, `moderation.*`). Spatie stays installed for one major version as a compatibility shim, then is removed. |

### 4.4 Gamification: the XP source of truth
- New table `xp_ledger(id, user_id, source, source_type, source_id, raw_delta, multiplier, delta, reversed_by, created_at)` with a **unique** index on `(user_id, source, source_type, source_id)`.
- The same like can't be awarded twice. An unlike writes a reversing row. Deleting a post reverses its row.
- `users.total_xp` becomes a **cached aggregate** of the ledger (rebuildable via `xp:rebuild`), so existing reads keep working.
- A migration seeds one `legacy_baseline` row per user from the current `total_xp`. **No user loses XP** at cut-over.
- This fixes D2 (the farming loop) by construction.

---

## 5. Installer design

### 5.1 Two entry points, one engine
- `php artisan platform:install` (CLI, scriptable, used by tests and by VPS/Docker users).
- A web wizard at `/install` for shared hosting.
- Both call the same `Installer` service, built from discrete steps that are each idempotent and individually testable.

### 5.2 Boot mode
- If `storage/app/installed.lock` is **absent** and there is no valid `.env`, the app boots in **installer mode**: file-based sessions, no DB access, only `/install/*` routes registered.
- After success the lock is written. Installer routes are then **not registered at all** (not just hidden). Re-running requires deleting the lock file *and* running `platform:install --force` from the CLI. There is no web path to re-run.

### 5.3 Steps
1. **Welcome:** product name (from `config/product.php`), version, licence summary.
2. **Requirements:** PHP version, extensions (`pdo_mysql, mbstring, openssl, sodium, gd|imagick, curl, zip, intl, fileinfo, sockets` for RCON), writable `storage/` and `bootstrap/cache/`, DB server version (MySQL ≥ 8.0 / MariaDB ≥ 10.6), `proc_open`/`exec` availability (informational only), outbound HTTPS (informational). Hard failures block. Warnings don't.
3. **Database:** host, port, name, user, password → test connection → check for existing tables. If tables are found: offer **Upgrade existing install** (§5.5) or stop. The wizard never silently migrates into a non-empty DB.
4. **Administrator:** name, email, password (min 12 chars, checked against `Password::uncompromised()` if online). **No default admin ever.** Today's seeder creates `admin@example.com / password`, which must go.
5. **Product setup:** community name, URL (validated against the current host), timezone, locale, mail (optional; can be done later).
6. **License:** upload or paste a signed licence file, verified **locally** (§8). An online activation call is attempted but not required. If offline, the installer proceeds and shows "activation pending".
7. **Modules:** lists the modules shipped in the package, with descriptions, dependencies (auto-selected) and licence state (licensed, not licensed with an upgrade link, or free).
8. **Install:** write `.env` atomically (temp file + rename, `0600` where the OS allows), `key:generate`, run **core baseline** migrations (§9.1), seed **only** required data (default groups, permission registry sync, levels if gamification is selected), install and enable the chosen modules in dependency order, create the admin, `storage:link`, cache warm-up, then a health check.
9. **Done:** enabled modules, required **cron** line (`* * * * * php artisan schedule:run`), queue worker command (Supervisor/systemd snippet, or "sync mode" warning for shared hosting), admin link. A one-time screen reminds the admin to delete or protect the installer if the host serves the project root.

### 5.4 Adding modules later
This is never a reinstall: Admin → Modules → Install/Enable, which runs the same `ModuleManager::install()` + `enable()`.

### 5.5 Fresh install vs. upgrade vs. adopting an existing LastCS/Echo database
- **Fresh:** baseline migrations (clean, squashed).
- **Platform upgrade:** `platform:update` runs pending core and module migrations with a backup first (§10).
- **Adoption** (your current local DB or any old LastCS install): `platform:adopt` detects the legacy schema by fingerprint (table and column checks), records the baseline as already-run, maps existing features to modules (e.g., `servers` rows exist → `gaming.servers` installed and enabled), writes the XP legacy baseline, then applies new migrations only. **No data is rewritten in place.**

---

## 6. Module manager (admin)

### 6.1 Screens
- **List:** cards or rows with icon, name, one-line value statement, category filter (Community, Gaming, Engagement, Monetization, Tools), search, state badge (Enabled / Disabled / Not installed / Update available / Error / Not licensed), installed vs. available version, health dot.
- **Detail drawer:**
  - what it does and what it adds (routes, nav items, permissions, scheduled tasks; generated from the manifest and registries);
  - dependencies and dependents (graph);
  - licence entitlement (included / expires / not included);
  - data owned (tables + row counts);
  - health checks with last run, errors and log excerpts;
  - changelog.
- **Actions:** Install, Enable, Disable, Configure, Update, Uninstall.
  - Every action shows a **pre-flight summary** before confirming. Example: "Disabling SourceBans hides Appeals and the ban badge. 142 appeals are kept."
  - Long operations run as a queued `ModuleOperation` with a progress view, plus a sync fallback for shared hosting.
- **Diagnostics tab:** failed boots, incompatible versions, missing dependencies, migration status per module.

### 6.2 First-party vs. future third-party
- **Now:** only modules inside `modules/` that are signed by the vendor are loaded. The release manifest lists the module ids and file hashes (§10), so a modified or unknown module shows as **"Unverified"**, and loading it requires the explicit `platform.allow_unverified_modules=true` setting plus a CLI confirmation.
- **Later (not now):** a third-party ecosystem needs a separate namespace, a capability declaration, a review process and probably a sandboxed extension API (no arbitrary service-container access). This is out of scope. There is no marketplace.

---

## 7. Theme architecture

### 7.1 What exists
- Nothing usable as a theme engine: one hard-coded dark look, 2,828 colour utilities in views, user theme columns dropped.
- The only "customization" is raw HTML group styling (D13). It is unsafe and must be replaced.

### 7.2 Design
- **Tokens first.** A token schema covering colour (background, surface, surface-2, text, text-muted, border, primary, primary-contrast, secondary, accent, success/warning/danger/info), typography (font families, scale, weights, line heights), radius, spacing scale, shadow, content width and density. Rendered as **CSS custom properties** on `:root`/`[data-theme]`.
- **Tailwind wired to tokens.** `tailwind.config.js` colours become `rgb(var(--c-primary) / <alpha-value>)` etc. Then a **codemod** replaces hard-coded utilities with semantic ones (`bg-zinc-900` → `bg-surface`, `text-orange-400` → `text-primary`, …). This is a mechanical but large change, done screen by screen with visual diff checks.
- **Theme package:** `themes/<id>/theme.json` (id, name, version, `requires.platform`, token defaults, presets), optional `theme.css` (scoped, pre-compiled) and preview image. Themes **cannot** ship PHP or override Blade in v1. That prevents code execution and upgrade breakage.
- **Initial themes:** Studio (light, the Playful Precision palette from the brief), Arena (dark, close to today's look, so existing communities see no surprise) and Canvas (neutral). They are token presets, not separate code.
- **Storage:** `theme_settings(theme_id, draft json, published json, published_at, published_by)` + `theme_revisions` for rollback. Branding assets (logo, favicon, background) go to the public disk with image validation and re-encoding.

### 7.3 Theme editor
- **Layout:** left panel with Colours, Typography, Layout, Branding, Components and Custom CSS tabs; right side a **live preview iframe** of real pages (home, forum, topic, profile, admin) with a desktop/tablet/mobile toggle.
- **Live preview:** the editor posts the draft to `/admin/appearance/preview-token`, gets a short-lived signed token, and the iframe loads `?_theme_preview=<token>`. A middleware applies the draft tokens for that response only. Unsaved-change guard on navigation.
- **Actions:** Save draft, Publish, Discard, Reset to theme defaults, Revisions (restore). Contrast checker warns when text/background fails WCAG AA.
- **Custom CSS:** behind the `appearance.custom_css` permission. Parsed with a real CSS parser (`sabberworm/php-css-parser`). Rejects `@import`, `url()` to non-whitelisted schemes, `expression()`, `behavior`, `-moz-binding`, and HTML (`</style`). All selectors are auto-scoped under `.app-root`. Size cap. Stored and served as a static file with a content hash, never inlined unescaped.
- **Group styling migration:** replace `css_prefix/suffix` HTML with structured fields (colour, weight, icon, badge style). Existing values are converted where parseable, the raw HTML columns are kept but ignored, and admins see a notice for anything not converted.

**Themes vs. modules:** themes change appearance only (tokens + scoped CSS). Modules change behaviour. A module may ship component styles, but only token-based ones, so every theme styles it automatically.

---

## 8. Licensing and entitlements

### 8.1 Replace, don't patch
Remove from the product (Phase 1):
- `Api/LicenseApiController` (mock validator with embedded keys);
- the `/api/license/*` routes;
- `public/api/*` (the license server, `licenses.json` and request log in the web root);
- `xodo-license-api/` (moves to a separate vendor repo);
- `LicenseValidationMiddleware` from the `web` group;
- the remote check in `LicenseService`.

Treat every key and token in those files as **compromised**.

### 8.2 Licence document (signed, offline-verifiable)
```json
{
  "license_id": "lic_…", "customer_id": "cus_…", "product": "echo-platform",
  "edition": "network", "issued_at": "2026-12-09T00:00:00Z",
  "domains": ["community.example.com"], "staging": {"max": 2, "patterns": ["*.test", "localhost", "staging.*"]},
  "installations_max": 1,
  "modules": [{"id": "gaming.*"}, {"id": "gamification"}],
  "updates_until": "2027-12-09", "support_until": "2027-12-09",
  "operate": "perpetual",
  "key_id": "k1"
}
```
- Signed with **Ed25519** (`sodium_crypto_sign_detached`, libsodium, bundled with PHP). The public keys (with `key_id` for rotation) are embedded in the product. The **private key exists only on the vendor licence server.**
- **Activation:** the installation sends `{license_id, install_id, domain}` → the server returns a signed **activation token** binding install id + domain. It is stored locally and verified locally on boot (cheap, cached in memory or files).

### 8.3 Rules (rights to operate vs. update vs. support)

| Situation | Behaviour |
|---|---|
| No server contact | Nothing changes. Optional revalidation (default weekly) refreshes revocation status. **After 30 days** without contact the admin sees a warning. The site keeps running indefinitely. |
| `updates_until` passed | The community and every **already-enabled** module keep working. The updater refuses releases whose `released_at` > `updates_until`. Admin banner: "renew to get updates". |
| Enabling a module after expiry | Allowed if the module is in `modules` **and** the installed module version was released ≤ `updates_until` ("you keep what you paid for"). |
| Module not in licence | It can't be installed or enabled. It shows as "Available with Network edition". |
| Wrong domain | The admin panel shows a licence warning and module enabling is blocked. **The public site keeps working.** Staging patterns are allowed up to `staging.max`. |
| Revoked (refund or fraud) | On the next successful revalidation: updates and new enabling are blocked, plus an admin warning. **No shutdown.** Enforcement beyond that is contractual. |

**Honesty:** a server owner can edit PHP. What this protects is *distribution* (private downloads, signed updates), *entitlement* (modules and updates) and *contract evidence*. It is not DRM.

### 8.4 Vendor-side licence server (separate app, never shipped)
A small Laravel app with customers, licences, installations, activations, domain transfers, renewals, revocations, release feed and signed downloads, audit log, and admin with 2FA. It later backs the customer portal. Its private key lives in an env var or KMS, never in the repo.

---

## 9. Database considerations

### 9.1 Fix the history once, then baseline
- The migration chain **cannot build a fresh database today** (10 issues, see `ECHO_PROJECT_AUDIT.md` addendum). Plan:
  1. Fix each broken migration minimally and guarded, so existing DBs are unaffected.
  2. Prove a clean `migrate:fresh` on MySQL 8 and MariaDB 10.6 in CI.
  3. Generate a **baseline schema** (`schema:dump`) as `database/schema/mysql-schema.sql` for fresh installs.
  4. Keep the historic migrations for adopting existing installs.
- The duplicate `settings`/`mail_logs`/`notifications` creations get one canonical definition, plus a reconciliation migration that adds any missing columns to whichever variant an existing DB has.

### 9.2 Module ownership without renaming tables
- **Laravel tracks migrations by file name, not path.** Moving `2025_09_18_170300_create_servers_table.php` into `modules/GameServers/database/migrations/` with the **same filename** means existing DBs see it as already run. This is the key trick that makes extraction non-destructive.
- No table renames, no prefixes for existing tables (too risky for adopted installs). **New** module tables use a prefix (`gs_`, `gm_`, `sb_` …).
- Existing module-owned **columns on `users`** stay where they are. Each module declares them in the manifest (`owns_columns`). New per-user module data goes to module tables (`user_steam_accounts`, `xp_ledger`, …).
- **Disable never runs `down()`.** Uninstall runs `down()` only for tables the module owns exclusively, after export and confirmation.
- Cross-module FKs: none to optional-module tables from Core. Module → Core FKs are allowed (`user_id`, `forum_id`).

### 9.3 Data hygiene to include
- `server_stats` retention (keep raw for N days, roll up hourly/daily aggregates).
- A unique index on `subscription_transactions.transaction_id` (fixes the IPN race).
- The `xp_ledger` unique index (§4.4).

---

## 10. Updates and distribution (summary)
- **Release artifact:** a zip with the code, `vendor/` (no dev dependencies), built assets, and `release.json` (version, released_at, min upgrade-from, module versions, SHA-256 per file), signed with Ed25519.
- **Updater:** check feed → licence `updates_until` check → download → verify signature and hashes → **DB backup** (mysqldump, or PHP fallback) + file backup → maintenance mode → swap code (`releases/<ver>` + `current` symlink where possible, in-place copy on shared hosting) → `migrate --force` → cache rebuild → `queue:restart` → health check → up.
- On failure: restore the code; **the DB is restored only by explicit admin choice** (rollback of data isn't automatically safe).
- Migrations must be **expand/contract**: add columns first, remove them only in a later major release.
- Manual path: upload the zip and run `php artisan platform:update --from=/path/release.zip`.

---

## 11. Migration roadmap (extraction order)

Each phase leaves a **working, tested app**. Estimates assume one experienced Laravel developer. With AI-assisted work, review and testing time stays the bottleneck.

| Phase | Work | Affected files (main) | Regression risks | Complexity / est. |
|---|---|---|---|---|
| **0. Safety** | `git init`, `.gitignore` (`.env`, `storage`, `vendor`, `node_modules`, `*.sql`, `licenses.json`), backup outside the repo, CI with MySQL 8 | repo root | none | XS: 0.5 d |
| **1. Stabilize** | Remove secrets/defaults (`config/plan.php`, PayPal receiver → settings), test/debug routes, `public/api`, backups/junk, mock licence API; fix the 10 migration bugs; add the `site_notifications` migration and missing views; MySQL 8 `sql_mode`; Font Awesome Pro and third-party font removal; **characterization tests**: HTTP smoke of all 334 routes as guest/member/admin + key flows | `routes/*`, `config/*`, `database/migrations/*`, `public/*`, `tests/*` | Hidden reliance on debug routes (unlikely) | M: 2–3 wk |
| **2. Kernel** | `platform_modules`, `ModuleRegistry` + cache, `ModuleManager` lifecycle, Nav/Slots/Permissions/Settings/Metrics/Benefits registries, domain events, CLI (`module:list/enable/disable/install/uninstall`), arch tests | new `app/Platform/*`, `bootstrap/app.php`, `Console/Kernel.php`, layouts (nav → registry) | Navigation regressions (D10/D11). The characterization tests catch these. | L: 3–4 wk |
| **3. PoC: `gaming.sourcebans`** | §11.1 | see below | appeals, login listener | M: 1–1.5 wk |
| **4. `gaming.servers` + `gaming.admin`** | Move servers, drivers, jobs, schedule, widgets, the server ↔ forum slot; RCON with allow-list, rate limit and audit | ServerController, Admin/ServerManagement, RconService, ServerQuery/*, Jobs/*, widgets, HomeController (widget slot), forums views (D5) | Home and forum widgets; scheduler | L: 2–3 wk |
| **5. `gaming.stats` + `integrations.steam`** | Adapters + profile tabs; Steam auth provider | ProfilePublic, Api/MinecraftLink, Cs16/Cs2/Plan, SteamController, profile views | Profile page (hub) | L: 2–3 wk |
| **6. `gamification`** | Events replace D1 calls; ledger + legacy baseline; metric-driven achievements (fixes 5-vs-14); badges, cosmetics, levels | Post/Topic/PostLike/StatusUpdate controllers, User.php (XP code out), AchievementService, listeners, admin views | XP totals and level changes; **the highest data risk** | XL: 3–4 wk |
| **7. `social`** | Status wall, chat, follow, feed | StatusUpdate, Chat, Follow*, Feed, Dashboard, nav | Dashboard (hub) | L: 2–3 wk |
| **8. `monetization`** | Payment provider abstraction (PayPal IPN adapter, sandbox switch, idempotent), benefit registry, lifecycle commands | PayPal, UserSubscription, Admin/AdminSubscription, User.php subscription code | Payments: double grants, lost benefits | L: 2–3 wk |
| **9. Groups-only authorization** | Map `role:` middleware to group permissions, permission registry UI, Spatie as a shim | routes, AuthServiceProvider, Group editor | Lock-outs. Needs a full permission matrix test. | L: 2 wk |
| **10. Themes** | Tokens, Tailwind mapping, codemod of 2,828 utilities (screen by screen), editor, group styling migration | all views, tailwind.config, new appearance admin | Visual regressions. Use screenshot diffs. | XL: 4–6 wk |
| **11. Installer + adopt** | §5 | new `app/Platform/Install/*` | Fresh install on hosts | L: 2–3 wk |
| **12. Licensing + licence server + updater** | §8, §10 | new; separate repo for the server | Lock-outs. Must fail open. | XL: 4–5 wk |
| **13. Docs, portal, marketing site** | — | — | — | L–XL |

**Total to a credible commercial 1.0: about 30–40 working weeks.** The prompt's later phases (customer portal, marketing site) come on top.

### 11.1 Best first module (PoC): **SourceBans** (`gaming.sourcebans`)

Why this one:
- It exercises **every** kernel feature at moderate size: its own routes (`/appeals`, `/admin/appeals`), its own table (`unban_appeals`), its own config (`config/sourcebans.php`), an **existing service provider** (`SourcebansServiceProvider`), a **core-event listener** (`CheckSourcebansOnLogin`), nav entries, permissions (appeal review), a notification (`AppealStatusChanged`), a Blade component (`ban-status-badge`), health checks (external DB reachability) and a dependency on another module (`gaming.servers`, `integrations.steam`).
- Few inbound references: `ProfilePublicController`, `ServerController` and `ban-status-badge` usage, all solvable with slots.
- Low data risk: read-only access to external SourceBans DBs, plus one small local table.

**Affected files:**
- *Moved:* `app/Services/Sourcebans/*`, `app/Models/Sourcebans/*`, `app/Models/UnbanAppeal.php`, `app/Http/Controllers/AppealController.php`, `app/Listeners/CheckSourcebansOnLogin.php`, `app/Providers/SourcebansServiceProvider.php`, `app/Notifications/AppealStatusChanged.php`, `app/View/Components/BanStatusBadge.php`, `resources/views/appeals/*`, `resources/views/components/ban-status-badge.blade.php`, `config/sourcebans.php`, `app/Console/Commands/SeedBanBypassPermissions.php`.
- *Migrations, same filenames:* `…131000_create_unban_appeals_table`, `…2025_09_29_000001_add_appeal_type_and_server_id_to_unban_appeals`.
- *Edited:* `routes/web.php` (remove the appeals block), `EventServiceProvider` (remove the listener), layouts (nav → registry), `ProfilePublicController`/`ServerController` (badge → slot).
- *Columns that stay on `servers`:* `sb_*`. They are declared as owned by `gaming.sourcebans` in its manifest.

**Acceptance test for the PoC:**
1. With the module enabled, every characterization test is green.
2. After `module:disable gaming.sourcebans`:
   - `/appeals` returns 404;
   - no nav entry;
   - a login triggers no SourceBans query (assert via a query listener);
   - profile and server pages render without the badge;
   - the `unban_appeals` rows are unchanged.
3. After re-enabling, everything is back and the data is intact.

**Note:** `gaming.servers` must exist as a module first, or SourceBans' dependency must be declared on Core temporarily. Recommended: do a **minimal `gaming.servers` shell** in Phase 2 (manifest + provider registering existing routes), then extract SourceBans fully in Phase 3.

---

## 12. Risks and testing strategy

### 12.1 Top risks (honest)
1. **Regression with no safety net.** There are zero product tests today, and the code was vibe-coded with central wiring. *Mitigation:* characterization tests (HTTP smoke of all routes as three roles, plus snapshot of key flows) **before** any extraction.
2. **XP and level data drift** during the gamification extraction. *Mitigation:* legacy baseline rows; a dry-run command that diffs old vs. new totals per user.
3. **Theme codemod scale** (2,828 utilities). *Mitigation:* tokens first while keeping visual parity with the "Arena" theme, convert screen by screen, use screenshot diffs.
4. **Laravel 10 is past its security support window** (security fixes ended February 2025). A controlled upgrade to a currently supported Laravel release is required before selling. Check the current support table at `laravel.com/docs/releases` at that time, and do the upgrade after the characterization tests exist (Phase 1→2).
5. **89 Composer security advisories** in the current lock file. Resolve with the framework upgrade.
6. **Scope.** The "build everything" brief is several months of work. Trying to do it in one pass would produce exactly the "disconnected mockups" it warns against.
7. **Licensing that fails closed.** All licence code must fail **open** for the public site. Tests must simulate the server being down, slow or returning garbage.

### 12.2 Test layers
- **Characterization:** route smoke × roles; golden HTML snippets for the home, forum, topic and profile pages.
- **Kernel:** discovery, manifest validation, dependency resolution (incl. cycles), enable/disable registers or unregisters routes, nav, listeners and schedule; disabled jobs no-op; data preserved; incompatible versions; failed boot isolation.
- **Module contract tests:** each module ships tests run in both enabled and disabled states.
- **Licensing:** valid signature, tampered payload, wrong key id, wrong domain, staging allowance, expired updates, module entitlement, offline grace, revoked.
- **Installer:** requirements, DB validation, lock, re-run protection, adopt mode on a fixture of the current schema.
- **Security:** XSS corpus against BBCode and group styling, CSRF, upload validation, RCON authorization and allow-list, rate limits, absence of debug routes.
- **Drivers:** query drivers against fake UDP/TCP responders. SourceBans and Plan repositories against SQLite/MySQL fixtures.
- **Tooling:** CI on MySQL 8 + MariaDB, Pint, PHPStan (start at level 4), architecture tests for module boundaries.

---

## 13. Recommended implementation sequence

1. **Phase 0–1 (stabilize).** No architecture work until a clean install works and the characterization tests are green. Also remove the secrets (and rotate them on the real servers).
2. **Framework upgrade** to a supported Laravel release, guarded by those tests.
3. **Module kernel + registries** with a minimal `gaming.servers` shell.
4. **PoC: SourceBans extraction**, proving enable/disable/data-preservation end to end.
5. **Game Servers + RCON → Stats + Steam → Gamification (ledger) → Social → Monetization.**
6. **Groups-only authorization.**
7. **Theme tokens + editor.**
8. **Installer + adopt mode.**
9. **Licensing (signed) + vendor licence server + updater + release pipeline.**
10. **Docs → customer portal → marketing site.**

Freemium boundary for launch: **free = Core (+ Steam + XenForo import)**; **paid = gaming modules, gamification, social, monetization**, licensed per module or per bundle ("Gaming Bundle").
