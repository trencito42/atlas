# Product implementation roadmap — Atlas

The target is an open-core product. The **forum core is free to install**, and the remaining features become **licensed, optional modules** that are not active by default. Estimates assume one developer and are deliberately rough.

Legend: ✅ done (with evidence in IMPLEMENTATION_STATUS.md) · 🟡 partial · ⬜ not started

| # | Phase | Status | Exit criteria |
|---|---|---|---|
| 0 | Safety & reassessment | ✅ | Backups, new repo, push disabled, local MySQL only, audit refreshed |
| 1 | Security & stabilization | ✅ / 🟡 | Secrets removed, debug routes gone, fresh install works, smoke tests green. **Open:** framework upgrade, `composer audit`, BBCode output audit |
| 2 | Core boundary | 🟡 | Core = identity, forum, PMs, notifications, admin, themes, licensing, installer. Kernel exists; most optional features still live in core |
| 3 | Module kernel | ✅ | Manifests, lifecycle, cache, extension points, middleware, CLI, tests |
| 4 | First extraction (`gaming.sourcebans`) | ✅ | Enable/disable/uninstall/purge with data preserved; legacy adoption; boundary test |
| 5 | Remaining extractions | ⬜ | In this order (fewest dependents first): `integrations.steam` → `gaming.servers` (+ query drivers) → `gaming.stats` (cs16-amxx, cs2-plugin, minecraft-plan adapters) → `gaming.admin` (RCON; Pterodactyl stays experimental/off) → `gamification` (XP ledger replaces direct XP calls) → `social` (status updates, chat) → `monetization` (payment provider abstraction) → `tools.migration` (XenForo) |
| 6 | Module Manager UI | 🟡 | Done: list, enable, disable, uninstall, dependency display. Open: settings per module (JSON schema), upload or install a module package, signature check |
| 7 | Themes & Theme Editor | ⬜ | Design tokens as CSS variables; Tailwind mapped to tokens; codemod for ~2.8k hard-coded utilities; `themes/<id>/theme.json` (no PHP); draft/publish with revisions; signed preview; sanitized custom CSS. Presets: Studio (light), Arena (current dark look), Canvas |
| 8 | Installer | ⬜ | Shared engine behind `platform:install` and the `/install` wizard; requirement checks; DB test; admin creation with an operator-chosen password; `installed.lock`; `platform:adopt` for legacy databases |
| 9 | Licensing | ⬜ | Ed25519-signed licence JSON (libsodium) with `key_id`; offline verification; fail-open for the public site; 30-day grace; `updates_until`/`support_until` separate from the perpetual right to run. **Licence server is a separate project; its private key never ships with the product.** Implements `Entitlements` |
| 10 | Updater | ⬜ | Signed update packages; pre-update backup prompt; maintenance mode; migrations; no automatic DB rollback promise |
| 11 | Customer portal | ⬜ | Licences, downloads, domains (separate app, shares the licence server) |
| 12 | UI polish | ⬜ | Remaining light-theme admin pages (mail logs) aligned; accessibility pass |
| 13 | Marketing site | ⬜ | "Playful Precision" palette (#FBFBF8, #FFFFFF, #17191B, #686C67, #A8F46B, #E8E9FC), Geist or Manrope. Only real, shipped capabilities; no invented testimonials or integrations |
| 14 | Tests & docs | 🟡 | 51 tests today. Add per-module feature tests on each extraction; admin/user docs |
| 15 | Release readiness | ⬜ | Every gate in RELEASE_CHECKLIST.md |

## Recommended next three steps

1. **Framework upgrade** to a supported Laravel release (and PHP ≥ 8.2), guarded by the smoke tests. Then run `composer audit` and fix the advisories.
2. **Extract `gaming.servers`.** This is the anchor that `gaming.stats`, `gaming.admin` and `gaming.sourcebans` will depend on. Move `Server.php`'s `sb_*` attributes into the SourceBans module at the same time.
3. **Installer engine (CLI first)**, so a clean "forum only" install exists to test each extraction against.

## Rough effort

* Phases 5–6: 8–12 weeks. Gamification and monetization are the riskiest.
* Phase 7 (themes): 4–6 weeks.
* Phases 8–10: 5–7 weeks.
* Phases 11–13: 4–6 weeks.

Total to a first sellable release: about 6–8 months of focused work for one developer.
