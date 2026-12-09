<?php

namespace App\Platform\Settings;

use Illuminate\Support\Facades\Storage;

/**
 * The customer's identity: what the community calls itself and how it looks
 * in the browser. Stored in the database (group "community") so a customer
 * can change it from Admin → Appearance → Branding without editing files.
 *
 * Resolution order for every value: database setting → config/product.php
 * (environment-provided default) → built-in neutral default.
 */
class CommunitySettings
{
    public const GROUP = 'community';

    /** key => [type, config fallback, default] */
    public const FIELDS = [
        'community.name' => ['string', 'product.community.name', 'Community'],
        'community.tagline' => ['string', null, ''],
        'community.description' => ['string', null, ''],
        'community.support_email' => ['string', 'product.community.support_email', null],
        'community.locale' => ['string', 'app.locale', 'en'],
        'community.logo' => ['string', null, null],
        'community.favicon' => ['string', null, null],
        'community.social_image' => ['string', null, null],
        'community.show_powered_by' => ['bool', 'product.community.show_powered_by', true],
    ];

    public function __construct(private readonly SettingsRepository $settings) {}

    public function get(string $key): mixed
    {
        [, $configKey, $default] = self::FIELDS[$key];
        $fallback = $configKey ? config($configKey, $default) : $default;

        return $this->settings->get($key, $fallback);
    }

    public function name(): string
    {
        return (string) $this->get('community.name');
    }

    public function tagline(): string
    {
        return (string) $this->get('community.tagline');
    }

    public function description(): string
    {
        return (string) $this->get('community.description');
    }

    public function supportEmail(): ?string
    {
        return $this->get('community.support_email') ?: null;
    }

    public function locale(): string
    {
        return (string) $this->get('community.locale');
    }

    public function showPoweredBy(): bool
    {
        return (bool) $this->get('community.show_powered_by');
    }

    public function logoUrl(): ?string
    {
        return $this->publicUrl($this->get('community.logo'));
    }

    public function faviconUrl(): string
    {
        return $this->publicUrl($this->get('community.favicon')) ?? asset('favicon.ico');
    }

    public function socialImageUrl(): ?string
    {
        return $this->publicUrl($this->get('community.social_image'));
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        $out = [];
        foreach (array_keys(self::FIELDS) as $key) {
            $out[$key] = $this->get($key);
        }

        return $out;
    }

    /** @param array<string, mixed> $values keys from FIELDS */
    public function update(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! isset(self::FIELDS[$key])) {
                continue;
            }
            $this->settings->set($key, $value, self::FIELDS[$key][0], self::GROUP);
        }
    }

    /**
     * Copies the database values over the config keys that existing views read
     * (`product.community.*`, `app.name`, `app.locale`), so every page uses the
     * customer's values without each view having to change.
     */
    public function applyToConfig(): void
    {
        config([
            'product.community.name' => $this->name(),
            'product.community.support_email' => $this->supportEmail(),
            'product.community.show_powered_by' => $this->showPoweredBy(),
            'app.name' => $this->name(),
        ]);

        if ($this->settings->has('community.locale')) {
            app()->setLocale($this->locale());
        }
    }

    private function publicUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }
}
