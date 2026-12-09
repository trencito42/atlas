<?php

namespace App\Platform\Settings;

use App\Models\Setting;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Customer-owned settings stored in the `settings` table.
 *
 * All rows are loaded once and cached; a write clears the cache. Values are
 * stored as text and cast on read according to the row's `type`
 * (string, int, bool, json). Reads never throw: during installation, or if
 * the database is unreachable, the caller's default is returned.
 */
class SettingsRepository
{
    public const CACHE_KEY = 'platform.settings.v1';

    /** @var array<string, array{value: ?string, type: string, group: ?string}>|null */
    private ?array $rows = null;

    public function __construct(private readonly Cache $cache) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $row = $this->rows()[$key] ?? null;
        if ($row === null || $row['value'] === null || $row['value'] === '') {
            return $default;
        }

        return self::cast($row['value'], $row['type']);
    }

    public function has(string $key): bool
    {
        return isset($this->rows()[$key]);
    }

    /** @return array<string, mixed> all settings in a group, cast */
    public function group(string $group): array
    {
        $out = [];
        foreach ($this->rows() as $key => $row) {
            if ($row['group'] === $group) {
                $out[$key] = $row['value'] === null ? null : self::cast($row['value'], $row['type']);
            }
        }

        return $out;
    }

    public function set(string $key, mixed $value, ?string $type = null, ?string $group = null): void
    {
        $type ??= $this->rows()[$key]['type'] ?? self::typeOf($value);

        $attributes = ['value' => self::serialize($value, $type), 'type' => $type];
        if ($group !== null) {
            $attributes['group'] = $group;
        }

        Setting::query()->updateOrCreate(['key' => $key], $attributes);
        $this->flush();
    }

    /** @param array<string, mixed> $values */
    public function setMany(array $values, ?string $group = null, array $types = []): void
    {
        foreach ($values as $key => $value) {
            $this->set($key, $value, $types[$key] ?? null, $group);
        }
    }

    public function forget(string $key): void
    {
        Setting::query()->where('key', $key)->delete();
        $this->flush();
    }

    public function flush(): void
    {
        $this->rows = null;
        $this->cache->forget(self::CACHE_KEY);
    }

    /** @return array<string, array{value: ?string, type: string, group: ?string}> */
    private function rows(): array
    {
        if ($this->rows !== null) {
            return $this->rows;
        }

        try {
            return $this->rows = $this->cache->rememberForever(self::CACHE_KEY, function () {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return Setting::query()->get(['key', 'value', 'type', 'group'])
                    ->mapWithKeys(fn ($s) => [$s->key => [
                        'value' => $s->value,
                        'type' => $s->type ?: 'string',
                        'group' => $s->group,
                    ]])->all();
            });
        } catch (Throwable) {
            return $this->rows = [];
        }
    }

    public static function cast(string $value, string $type): mixed
    {
        return match ($type) {
            'int', 'integer' => (int) $value,
            'bool', 'boolean' => in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true),
            'json', 'array' => json_decode($value, true),
            'float' => (float) $value,
            default => $value,
        };
    }

    private static function serialize(mixed $value, string $type): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'bool', 'boolean' => $value ? '1' : '0',
            'json', 'array' => json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    }

    private static function typeOf(mixed $value): string
    {
        return match (true) {
            is_bool($value) => 'bool',
            is_int($value) => 'int',
            is_float($value) => 'float',
            is_array($value) => 'json',
            default => 'string',
        };
    }
}
