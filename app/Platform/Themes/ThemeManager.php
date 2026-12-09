<?php

namespace App\Platform\Themes;

use App\Models\User;
use App\Platform\Settings\SettingsRepository;
use Composer\Semver\Semver;
use Illuminate\Http\Request;
use Throwable;

/**
 * Discovers, validates and resolves community themes.
 *
 * Bundled themes live in resources/themes, installed ones in the folder set by
 * platform.themes_path. The active theme id is a setting (appearance.theme).
 * Resolution never fails: an unknown, invalid or incompatible theme falls back
 * to the default theme, so a broken theme cannot take the community offline.
 */
class ThemeManager
{
    public const DEFAULT = 'playful-precision';

    public const SETTING = 'appearance.theme';

    public const PREVIEW_SESSION_KEY = 'theme_preview';

    private const ALLOWED_FONTS = ['Manrope Variable'];

    private const SEMANTIC = ['canvas', 'surface', 'raised', 'line', 'ink', 'muted', 'accent', 'accent-strong', 'on-accent', 'highlight', 'white'];

    private const SHADES = '(50|100|200|300|400|500|600|700|800|900|950)';

    private const STATUS = '(red|green|blue|amber|yellow|purple|rose|cyan|emerald|indigo|pink|gray|fuchsia|slate|sky|teal|lime|violet)';

    /** @var array<string, Theme>|null */
    private ?array $themes = null;

    public function __construct(private readonly SettingsRepository $settings) {}

    /** @return array<string, Theme> */
    public function all(): array
    {
        if ($this->themes !== null) {
            return $this->themes;
        }

        $themes = [];
        foreach ([[resource_path('themes'), true], [(string) config('platform.themes_path'), false]] as [$dir, $bundled]) {
            if ($dir === '' || ! is_dir($dir)) {
                continue;
            }
            foreach (glob($dir.'/*/theme.json') ?: [] as $file) {
                $theme = $this->load($file, $bundled);
                // A bundled theme always wins over an installed copy with the same id.
                if (! isset($themes[$theme->id]) || ! $themes[$theme->id]->bundled) {
                    $themes[$theme->id] = $theme;
                }
            }
        }
        ksort($themes);

        return $this->themes = $themes;
    }

    public function find(string $id): ?Theme
    {
        return $this->all()[$id] ?? null;
    }

    public function activeId(): string
    {
        return (string) ($this->settings->get(self::SETTING) ?: self::DEFAULT);
    }

    /** The theme public pages use: preview (admins only) → setting → default. */
    public function resolve(?Request $request = null): Theme
    {
        $request ??= request();
        $preview = $request->hasSession() ? $request->session()->get(self::PREVIEW_SESSION_KEY) : null;
        if (is_string($preview) && $this->canPreview($request->user())) {
            $theme = $this->find($preview);
            if ($theme?->isUsable()) {
                return $theme;
            }
        }

        $theme = $this->find($this->activeId());

        return $theme?->isUsable() ? $theme : $this->fallback();
    }

    /** True when the configured theme cannot be used and the default is shown instead. */
    public function isFallingBack(): bool
    {
        $theme = $this->find($this->activeId());

        return ! $theme || ! $theme->isUsable();
    }

    public function fallback(): Theme
    {
        $theme = $this->find(self::DEFAULT);
        if (! $theme || ! $theme->isUsable()) {
            throw new \RuntimeException('The default theme is missing or invalid. Reinstall resources/themes/'.self::DEFAULT.'.');
        }

        return $theme;
    }

    /** Variant for this visitor: their preference when the theme offers it, else the theme default. */
    public function variant(Theme $theme, ?User $user): string
    {
        $preference = $user?->theme_preference;

        return is_string($preference) && $theme->hasVariant($preference) ? $preference : $theme->defaultVariant;
    }

    public function activate(string $id): Theme
    {
        $theme = $this->find($id);
        if (! $theme) {
            throw new \InvalidArgumentException("Theme [{$id}] is not installed.");
        }
        if (! $theme->isUsable()) {
            throw new \InvalidArgumentException("Theme [{$id}] cannot be activated: ".implode(' ', $theme->errors ?: ['It is not compatible with this version.']));
        }
        $this->settings->set(self::SETTING, $theme->id, 'string', 'appearance');

        return $theme;
    }

    public function canPreview(?User $user): bool
    {
        return (bool) $user?->hasRole('Admin');
    }

    /** CSS custom properties for the resolved theme and variant. Values are validated, so this is safe to inline. */
    public function css(Theme $theme, string $variant): string
    {
        $lines = [];
        foreach ($theme->tokens($variant) as $key => $value) {
            $lines[] = "--t-{$key}:{$value}";
        }
        $lines[] = '--t-radius:'.$theme->radius;
        $lines[] = "--t-font-sans:'".$theme->font."'";
        $lines[] = 'color-scheme:'.$theme->colorScheme($variant);

        return ':root{'.implode(';', $lines).'}';
    }

    /** Hex colour for <meta name="theme-color">. */
    public function metaColor(Theme $theme, string $variant): string
    {
        $rgb = explode(' ', $theme->tokens($variant)['canvas'] ?? '255 255 255');

        return sprintf('#%02x%02x%02x', ...array_map('intval', $rgb));
    }

    public static function platformVersion(): string
    {
        // Pre-release suffixes (0.1.0-dev) are ignored for compatibility checks.
        return (string) preg_replace('/[-+].*$/', '', (string) config('product.platform.version', '0.0.0'));
    }

    private function load(string $file, bool $bundled): Theme
    {
        $dir = dirname($file);
        $folder = basename($dir);
        $errors = [];

        try {
            $data = json_decode((string) file_get_contents($file), true, 32, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            $data = null;
        }
        if (! is_array($data)) {
            return new Theme($folder, $folder, '0.0.0', '', '', '', 'light', self::ALLOWED_FONTS[0], '1rem', [], $dir, $bundled, ['theme.json is not valid JSON.'], false);
        }

        $id = (string) ($data['id'] ?? '');
        if (! preg_match('/^[a-z0-9][a-z0-9-]{1,48}$/', $id)) {
            $errors[] = 'The id must be lowercase letters, digits and dashes.';
            $id = $folder;
        } elseif ($id !== $folder) {
            $errors[] = "The id [{$id}] must match its folder name [{$folder}].";
        }

        $version = (string) ($data['version'] ?? '');
        if (! preg_match('/^\d+\.\d+\.\d+$/', $version)) {
            $errors[] = 'The version must look like 1.0.0.';
        }

        $requires = (string) ($data['requires']['platform'] ?? '');
        $compatible = false;
        if ($requires === '') {
            $errors[] = 'requires.platform is missing.';
        } else {
            try {
                $compatible = Semver::satisfies(self::platformVersion(), $requires);
            } catch (Throwable) {
                $errors[] = 'requires.platform is not a valid version constraint.';
            }
        }

        $font = (string) ($data['fonts']['sans'] ?? self::ALLOWED_FONTS[0]);
        if (! in_array($font, self::ALLOWED_FONTS, true)) {
            $errors[] = "Font [{$font}] is not bundled with the platform.";
            $font = self::ALLOWED_FONTS[0];
        }

        $radius = (string) ($data['radius'] ?? '1rem');
        if (! preg_match('/^(0|\d{1,2}(\.\d{1,3})?(rem|px))$/', $radius)) {
            $errors[] = 'The radius must be a length such as 0.75rem.';
            $radius = '1rem';
        }

        $variants = [];
        foreach ((array) ($data['variants'] ?? []) as $name => $variant) {
            if (! in_array($name, ['light', 'dark'], true) || ! is_array($variant)) {
                $errors[] = "Unknown variant [{$name}]; use light or dark.";

                continue;
            }
            $tokens = [];
            foreach ((array) ($variant['tokens'] ?? []) as $key => $value) {
                if (! is_string($key) || ! $this->isAllowedToken($key)) {
                    $errors[] = "Unknown token [{$key}] in variant [{$name}].";

                    continue;
                }
                if (! is_string($value) || ! $this->isRgbTriplet($value)) {
                    $errors[] = "Token [{$key}] in variant [{$name}] must be three numbers 0-255, e.g. \"23 25 27\".";

                    continue;
                }
                $tokens[$key] = $value;
            }
            foreach (['canvas', 'surface', 'ink', 'accent'] as $required) {
                if (! isset($tokens[$required])) {
                    $errors[] = "Variant [{$name}] is missing the [{$required}] token.";
                }
            }
            $variants[$name] = ['color_scheme' => $name, 'tokens' => $tokens];
        }

        $default = (string) ($data['default_variant'] ?? 'light');
        if (! isset($variants[$default])) {
            $errors[] = "The default variant [{$default}] is not defined.";
        }

        return new Theme(
            id: $id,
            name: mb_substr(trim((string) ($data['name'] ?? $id)), 0, 60) ?: $id,
            version: $version ?: '0.0.0',
            author: mb_substr(trim((string) ($data['author'] ?? '')), 0, 80),
            description: mb_substr(trim((string) ($data['description'] ?? '')), 0, 300),
            requires: $requires,
            defaultVariant: $default,
            font: $font,
            radius: $radius,
            variants: $variants,
            path: $dir,
            bundled: $bundled,
            errors: array_values(array_unique($errors)),
            compatible: $compatible,
        );
    }

    private function isAllowedToken(string $key): bool
    {
        return in_array($key, self::SEMANTIC, true)
            || preg_match('/^(zinc|orange|orange-text)-'.self::SHADES.'$/', $key) === 1
            || preg_match('/^text-'.self::STATUS.'-(100|200|300|400|500)$/', $key) === 1;
    }

    private function isRgbTriplet(string $value): bool
    {
        if (! preg_match('/^(\d{1,3}) (\d{1,3}) (\d{1,3})$/', $value, $m)) {
            return false;
        }

        return (int) $m[1] <= 255 && (int) $m[2] <= 255 && (int) $m[3] <= 255;
    }
}
