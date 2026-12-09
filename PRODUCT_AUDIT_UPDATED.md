# Product audit — update after the first implementation pass (2026-12-09)

This re-assesses the original audit (`docs/discovery/ECHO_PROJECT_AUDIT.md`) after the security pass, the fresh-install fixes and the first module extraction. Scores are on the same 1–10 scale as the original.

| Dimension | Before | Now | Why it moved |
|---|---|---|---|
| Security | 3 | 5 | Hard-coded secrets, debug routes, CAPTCHA bypass, IPN weaknesses, stored XSS and mass assignment are fixed. Still held back by the unsupported framework and dependency advisories |
| Installability | 2 | 5 | A fresh install now works end to end with no default password in production. Still no installer |
| Maintainability | 4 | 5 | Characterization tests exist (51), and module boundaries are enforced by a test. Most features are still coupled in core |
| Modularity | 1 | 4 | A real kernel plus one real module. Seven planned modules remain |
| Commercial readiness | 2 | 3 | Configurable identity and licensed assets removed. No licensing, installer, themes or docs site |
| Feature breadth | 8 | 8 | Unchanged. Nothing was removed |

## Product position (unchanged)

A gaming-community platform with forum, profiles and Steam-oriented game-server features in one package is still the differentiator. The open-core split (free forum, paid gaming, gamification, social and monetization modules) is now technically feasible: the kernel can gate module activation through `Entitlements`.

## Biggest remaining risks

1. **Framework end-of-life.** It is a blocker for any sale.
2. **Extraction effort.** Gamification and monetization touch many controllers (direct XP calls in posts, topics and status updates). The XP ledger must come before or together with that extraction.
3. **Licensing credibility.** Customers will expect working licences, updates and support. The licence server and the updater are separate deliverables.
4. **Content and IP clean-up.** Legacy community texts and possibly third-party game art must be replaced before distribution.
5. **Old credentials** in bundles already sold and on disks must be rotated by the owner (SECURITY_REMEDIATION.md §1).
