# Release and licensing policy

> Draft policy for the commercial edition. Prices and final durations are a business
> decision; the mechanics below are what the software implements.

## What a licence gives you

A licence is a signed file verified on your own server, offline. It carries separate
entitlements:

| Entitlement | Default term | What it covers | When it ends |
|---|---|---|---|
| **Use** | Perpetual | Running every version you obtained while your updates entitlement was active, on your licensed domain(s) | Never ends |
| **Updates** | 12 months | New feature, compatibility and maintenance releases published in the term | You keep the last version published in your term; newer releases are not offered |
| **Security fixes** | 12 months (may be extended separately) | Security releases published in the term | Same as updates, for security releases |
| **Support** | 12 months | Help from the vendor | Support requests are not accepted |
| **Modules** | Perpetual | Licensed optional modules listed in the licence | Never ends for the versions you have |

**Expiry never shuts down a community.** No feature, module, page or data becomes
unavailable when an entitlement ends or when the licence is removed. Expiry only affects
which *new* releases the updater may install and whether support is active. Licensed
modules that are already enabled keep running; a module the licence does not cover simply
cannot be newly enabled.

There is no remote kill switch and no phone-home requirement: verification uses the
vendor's public key bundled with the platform. This is a licence check, not DRM; we do not
claim it cannot be bypassed.

## Release types

Versions follow semantic versioning: `MAJOR.MINOR.PATCH`.

| Type | Example | Contains | Updater behaviour |
|---|---|---|---|
| Patch | 1.4.2 → 1.4.3 | Bug fixes, security fixes, no schema changes that remove data | May be applied automatically if the admin turned that on |
| Security | marked `security: true` | A fix for a vulnerability, published as a patch release | May be applied automatically if the admin turned that on; covered by the security entitlement |
| Minor | 1.4 → 1.5 | New features, additive migrations, deprecations announced | Offered; applied after admin confirmation |
| Major | 1.x → 2.0 | Breaking changes (theme tokens, module API, PHP/database requirements) | Never automatic; requires explicit approval and a reviewed upgrade guide |

Compatibility promises inside a major version:

- Module manifests and the extension API (`ExtensionRegistry`, `module.json`) stay compatible.
- Theme manifests stay compatible; new tokens are optional with defaults.
- Migrations are additive. A minor or patch release never drops a column or table that
  holds customer data. Anything destructive waits for a major release and is called out in the upgrade guide.
- Supported PHP versions are only raised in a major release.

## Security releases

- Fixed in the current minor of each supported major version.
- Published with a short advisory (affected versions, severity, workaround) once a fix is
  available.
- Licences whose security entitlement covers the release date can install it even if their
  feature-updates entitlement has ended.

## Rollback

The updater takes a backup before applying a release and can restore files from it. Database
rollback is **not** automatic and not guaranteed to be safe: migrations may have changed data.
Restoring the database means restoring the backup taken before the update, which loses
anything written after it. The updater says this explicitly before every update.
