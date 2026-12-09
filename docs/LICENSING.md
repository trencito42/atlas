# Licensing (technical)

Business rules: [RELEASE_POLICY.md](RELEASE_POLICY.md).

## Files

| Piece | Where | Ships to customers |
|---|---|---|
| Verifier, entitlements, admin page | `app/Platform/Licensing`, `Admin\LicenseController` | Yes |
| Vendor **public** keys | `config/licensing.php` (`public_keys`) | Yes |
| Issuer CLI | `tools/licence-issuer/issue.php` | **No** (`/tools` is export-ignored) |
| Vendor **signing (private) key** | Offline / licence server only | **Never.** The issuer refuses to read or write a key inside the repository |

## Licence file

```json
{
  "key_id": "atlas-2027-01",
  "payload": "<base64 of the licence JSON>",
  "signature": "<base64 Ed25519 detached signature of the decoded payload bytes>"
}
```

The signature covers the exact payload bytes, so no JSON canonicalisation is needed.

Payload (format 1):

```json
{
  "format": 1,
  "licence_id": "L-2027-0001",
  "licensee": "Frag Hall Ltd",
  "edition": "pro",
  "issued_at": "2027-01-15",
  "entitlements": {
    "updates_until": "2028-01-15",
    "security_until": "2028-07-15",
    "support_until": "2028-01-15",
    "modules": ["gaming.sourcebans"]
  },
  "domains": ["fraghall.example"]
}
```

- `modules`: module ids, or `"*"` for every licensed module.
- `domains`: optional; subdomains match; `localhost`, `*.test`, `*.localhost` and `*.local` always pass.
  A domain mismatch is reported as a warning; it does not disable anything.

## Behaviour

- Free/core modules (`"edition": "free"`) never need a licence.
- `LicensedEntitlements` is asked only when a module is **enabled**. Enabled modules are never
  switched off by licensing.
- The updater (next phase) uses `Licence::coversRelease($releasedAt, $security)`.
- `LICENSING_ENFORCE=false` turns checks off (default in `local` and `testing`).

## Issuing (vendor)

```bash
php tools/licence-issuer/issue.php keygen atlas-2027-01 /secure/offline/atlas-2027-01.key
# add the printed public key to config/licensing.php in the next release
php tools/licence-issuer/issue.php sign /secure/offline/atlas-2027-01.key atlas-2027-01 licence.json > customer.lic
```

Key rotation: add a new `key_id` to `public_keys` in a release, sign new licences with it,
and keep the old public key until every licence signed with it has been reissued.

The production licence server and customer portal are separate projects and are not part of
this repository.
