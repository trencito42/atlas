# Themes

A theme changes how the **community** looks. It never changes what the community does,
and it never touches the **Admin CP**, which has its own design system
(`resources/admin`, `tailwind.admin.config.js`).

## What a theme is

A folder with a single `theme.json` manifest of design tokens. Themes contain **no PHP,
no Blade and no JavaScript**, so installing one cannot run code, read data or change
permissions. That is the security boundary: a theme is data, validated before use.

```
themes/
  ocean/
    theme.json
```

Bundled themes live in `resources/themes/` (`playful-precision`, `midnight`) and cannot be
replaced by an installed theme with the same id. Installed themes go in the folder set by
`PLATFORM_THEMES_PATH` (default `themes/`).

## Manifest

```json
{
  "id": "ocean",
  "name": "Ocean",
  "version": "1.0.0",
  "author": "Example Studio",
  "description": "Cool blues.",
  "requires": { "platform": ">=0.1 <2.0" },
  "default_variant": "light",
  "fonts": { "sans": "Manrope Variable" },
  "radius": "0.75rem",
  "variants": {
    "light": { "tokens": { "canvas": "251 251 248", "surface": "255 255 255", "ink": "23 25 27", "accent": "56 189 248" } },
    "dark":  { "tokens": { "canvas": "12 18 24",   "surface": "18 26 34",   "ink": "236 244 250", "accent": "56 189 248" } }
  }
}
```

| Field | Rules |
|---|---|
| `id` | lowercase letters, digits, dashes; must equal the folder name |
| `version` | `MAJOR.MINOR.PATCH` |
| `requires.platform` | Composer-style constraint, checked against `product.platform.version` (pre-release suffix ignored) |
| `fonts.sans` | one of the fonts bundled with the platform (currently `Manrope Variable`) |
| `radius` | a length such as `0.75rem` or `12px` |
| `variants` | `light` and/or `dark`; `default_variant` must be one of them |
| tokens | values are three numbers 0–255 separated by spaces (`"23 25 27"`) |

### Tokens

Required in every variant: `canvas`, `surface`, `ink`, `accent`.

| Group | Tokens | Used for |
|---|---|---|
| Semantic | `canvas`, `surface`, `raised`, `line`, `ink`, `muted`, `accent`, `accent-strong`, `on-accent`, `highlight` | New templates (`bg-canvas`, `text-ink`, `bg-accent`, …) |
| Legacy surfaces | `zinc-50` … `zinc-950`, `white` | Existing templates that use `bg-zinc-900`, `text-white`, … |
| Legacy accent | `orange-50` … `orange-950` (fills, borders), `orange-text-50` … `orange-text-950` (text, focus rings) | Existing templates that use the orange accent |
| Status text | `text-{red,green,blue,amber,…}-{100..500}` | Lets a light theme darken pale status text for contrast |

Unknown tokens, invalid values, an incompatible version or a missing required token make
the theme **unusable**: it is listed with its problems in Admin → Appearance → Themes and
cannot be activated or previewed.

## Switching safely

- **Preview**: Admin → Appearance → Themes → *Preview* shows the theme to you only (stored
  in your session) with a banner to apply or exit. Visitors are unaffected.
- **Activate**: stores the id in the `appearance.theme` setting. The change is audit-logged.
- **Fallback**: if the active theme disappears, becomes invalid or incompatible after an
  update, visitors automatically get the default theme (`playful-precision`), System health
  reports a warning, and the Themes page explains why. A broken theme cannot take the site
  down or lock admins out.
- **Variants**: members pick light or dark in their profile; if the theme has only one
  variant, that one is used.

## How it works

`ThemeManager` validates the manifest and prints the tokens as CSS custom properties
(`--t-canvas: 251 251 248; …`) in a `<style>` element of the public layouts. Tailwind
(`tailwind.config.js`) maps colour utilities to those properties, so one compiled
stylesheet serves every theme and switching needs no rebuild.

## Limits (by design, for now)

- No template overrides: templates are PHP (Blade) and would break the "no code" boundary.
- Fonts are limited to the bundled set, so themes never load third-party font services.
- Custom CSS files are not supported yet.
