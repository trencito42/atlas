<?php

namespace App\Platform\Themes;

/**
 * A community theme: presentation only.
 *
 * A theme is a theme.json manifest of design tokens (colours, radius, font
 * choice from the bundled set) per variant. Themes contain no PHP and no Blade,
 * so installing one can never execute code or change behaviour, and an Admin CP
 * page can never be affected by it.
 */
final class Theme
{
    /**
     * @param  array<string, array{color_scheme: string, tokens: array<string, string>}>  $variants
     * @param  list<string>  $errors  validation problems; a theme with errors is never activated
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $version,
        public readonly string $author,
        public readonly string $description,
        public readonly string $requires,
        public readonly string $defaultVariant,
        public readonly string $font,
        public readonly string $radius,
        public readonly array $variants,
        public readonly string $path,
        public readonly bool $bundled,
        public readonly array $errors = [],
        public readonly bool $compatible = true,
    ) {}

    public function isUsable(): bool
    {
        return $this->errors === [] && $this->compatible;
    }

    public function hasVariant(string $variant): bool
    {
        return isset($this->variants[$variant]);
    }

    /** @return array<string, string> */
    public function tokens(string $variant): array
    {
        return $this->variants[$variant]['tokens'] ?? $this->variants[$this->defaultVariant]['tokens'] ?? [];
    }

    public function colorScheme(string $variant): string
    {
        return $this->variants[$variant]['color_scheme'] ?? $this->variants[$this->defaultVariant]['color_scheme'] ?? 'light';
    }

    /** A few colours for previews in the Admin CP. */
    public function swatches(?string $variant = null): array
    {
        $tokens = $this->tokens($variant ?? $this->defaultVariant);

        return array_filter([
            'canvas' => $tokens['canvas'] ?? null,
            'surface' => $tokens['surface'] ?? null,
            'ink' => $tokens['ink'] ?? null,
            'muted' => $tokens['muted'] ?? null,
            'accent' => $tokens['accent'] ?? null,
            'highlight' => $tokens['highlight'] ?? null,
        ]);
    }
}
