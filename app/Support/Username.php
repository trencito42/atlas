<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * One definition of what a username may look like, used by registration,
 * the admin user editor and accounts created from external providers.
 */
final class Username
{
    public const PATTERN = '/^[A-Za-z0-9_\-\. ]+$/';

    /** Validation rules for a new or changed username. */
    public static function rules(?int $ignoreUserId = null): array
    {
        return [
            'required',
            'string',
            'min:3',
            'max:32',
            'regex:' . self::PATTERN,
            'not_regex:#(https?:|www\.|@|/|\\\\)#i',
            'unique:users,name' . ($ignoreUserId ? ',' . $ignoreUserId : ''),
        ];
    }

    /**
     * Turns a display name from an external provider (Steam, imports) into a
     * valid, unused username. The original display name is stored separately.
     */
    public static function fromExternal(?string $displayName, string $fallback = 'member'): string
    {
        $base = Str::ascii((string) $displayName);
        $base = preg_replace('/[^A-Za-z0-9_\-\. ]+/', '', $base);
        $base = trim(preg_replace('/\s+/', ' ', $base), " .-");
        $base = Str::limit($base, 24, '');
        if (strlen($base) < 3) {
            $base = $fallback;
        }

        $candidate = $base;
        $i = 1;
        while (User::where('name', $candidate)->exists()) {
            $candidate = Str::limit($base, 24, '') . '_' . (++$i);
        }

        return $candidate;
    }
}
