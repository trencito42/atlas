<?php

namespace App\Platform\Updates;

use Carbon\CarbonImmutable;

final class Release
{
    public const PATCH = 'patch';

    public const MINOR = 'minor';

    public const MAJOR = 'major';

    public function __construct(
        public readonly string $version,
        public readonly CarbonImmutable $releasedAt,
        public readonly bool $security,
        public readonly string $requiresPhp,
        public readonly string $minimumFrom,
        public readonly string $packageUrl,
        public readonly string $sha256,
        public readonly int $size,
        public readonly string $notes,
    ) {}

    /** patch | minor | major, relative to the installed version. */
    public function typeFrom(string $installed): string
    {
        [$a, $b] = [self::parts($installed), self::parts($this->version)];
        if ($b[0] !== $a[0]) {
            return self::MAJOR;
        }

        return $b[1] !== $a[1] ? self::MINOR : self::PATCH;
    }

    public function isNewerThan(string $installed): bool
    {
        return version_compare(self::normalize($this->version), self::normalize($installed), '>');
    }

    public static function normalize(string $version): string
    {
        return (string) preg_replace('/[-+].*$/', '', $version);
    }

    /** @return array{0: int, 1: int, 2: int} */
    private static function parts(string $version): array
    {
        $p = array_map('intval', explode('.', self::normalize($version)) + [0, 0, 0]);

        return [$p[0], $p[1], $p[2]];
    }
}
