# Modular architecture

This document describes how the module system in this repository **actually works**. The longer design rationale and the target module map are in `docs/discovery/MODULAR_ARCHITECTURE_PLAN.md`.

## Pieces

| Piece | Location | Role |
|---|---|---|
| Manifest | `modules/<Name>/module.json` | Id, version, edition, platform constraint, dependencies, providers, owned data |
| `ModuleRepository` | `app/Platform/Modules` | Discovers manifests on disk. Invalid manifests are reported, not fatal |
| `platform_modules` table | migration `2026_12_09_000001` | Persistent lifecycle state per module |
| `ModuleRegistry` | `app/Platform/Modules` | Answers "which modules are active?" from the compiled cache `bootstrap/cache/modules.php`. A request makes no DB query for this |
| `ModuleManager` | `app/Platform/Modules` | Lifecycle operations and their rules |
| `PlatformServiceProvider` | `app/Providers` | Registers providers of **enabled** modules; loads migrations of installed modules; adds `@module` and `@extensionSlot` |
| `ExtensionRegistry` | `app/Platform/Extensions` | The only channel from core to modules: data contributions, view slots, navigation |
| `module:<id>` middleware | `EnsureModuleEnabled` | Returns 404 for module routes when the module is not enabled |
| `Entitlements` | interface | Licence hook called before enabling. Currently `AllowAllEntitlements`; replaced in the licensing phase |
| Admin UI | `Admin\ModuleController`, `/admin/modules` | Enable, disable and uninstall (no purge from the web) |
| CLI | `module:list`, `module <action> <id>` | `install`, `enable`, `disable`, `uninstall [--purge]`, `refresh` |

## Lifecycle

```
discovered ──install──▶ installed ──enable──▶ enabled
                            ▲   ◀──disable──    │
                            └──────enable───── disabled
installed/disabled ──uninstall──▶ uninstalled   (data kept)
uninstalled ──enable──▶ enabled                 (migrations re-run; existing data reused)
uninstall --purge                               drops ONLY the tables/columns declared in data.*
```

Rules enforced in `ModuleManager` and covered by tests:

* **Enable** needs a compatible platform version (`requires.platform`), all dependencies enabled at compatible versions, and an entitlement. Enabling runs any pending migrations of the module.
* **Disable** never touches data or schema. It is refused while an enabled module depends on this one.
* **Uninstall** is refused while the module is enabled or while any installed module depends on it. It keeps data unless `--purge` is given.
* **Purge** is CLI-only, needs confirmation, drops only what the manifest declares, and forgets the module's migration records so a later install rebuilds the schema.
* A module whose folder was removed is never loaded, whatever the DB says.

## Writing a module

```
modules/Example/
├── module.json
├── Providers/ExampleServiceProvider.php   # extends App\Platform\Modules\ModuleServiceProvider
├── routes/web.php                         # loaded with ['web', 'module:<id>']
├── resources/views/                       # namespace from $viewNamespace
├── database/migrations/                   # run by the platform on install/enable
└── config/example.php                     # mergeConfigFrom() in register()
```

The namespace is `Modules\Example\…` (Composer PSR-4 `"Modules\\": "modules/"`). Core code must never reference `Modules\…`; `tests/Unit/ArchitectureTest.php` enforces this.

### Extension points used by core today

| Point | Kind | Where core uses it |
|---|---|---|
| `server.form.rules` | data (validation rules) | `ServerController::store/update` |
| `server.form.fields` | view slot | `servers/create`, `servers/edit` |
| `server.show` | data (`cs2Bans`, `cs2Staff`) | `ServerController::show` |
| `profile.public` | data (`banHistory`) | `ProfilePublicController` |
| `layout.notices` | view slot | `layouts/app` under the navigation |
| `admin` | navigation | admin dropdown in `layouts/navigation` |
| `App\Events\AppealApproved` | domain event | `AppealController::updateStatus` |

Add a new point only where core genuinely needs a module's contribution, and name it after the core location, not after the module.

## First extracted module: `gaming.sourcebans`

* Code moved from `app/` to `modules/SourceBans/`: models, repository, connection setup, login ban check, ban banner, server form fields, server and profile data, and lifting a ban on appeal approval.
* Schema: the `servers.sb_*` columns. Their two migrations moved into the module **with the same file names**, so existing databases do not re-run them.
* Upgrade path: migration `2026_12_09_000002_adopt_legacy_modules` records the module as **enabled** when `servers.sb_db_host` already exists. Existing communities therefore lose nothing.
* Appeals (`unban_appeals`) stay in core because they also cover site bans.

## Known coupling still in core (to remove with later extractions)

* `App\Models\Server` still lists `sb_*` in `$fillable`, `$hidden` and `$casts`. This is harmless when the columns are absent, but it belongs to the module.
* Views use the neutral variable names `cs2Bans`/`cs2Staff` for SourceBans data.
* Everything else in the target module map (servers, stats adapters, RCON, gamification, social, monetization, Steam, XenForo import) is still in core. See the roadmap.
