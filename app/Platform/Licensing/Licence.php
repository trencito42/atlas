<?php

namespace App\Platform\Licensing;

use Carbon\CarbonImmutable;

/**
 * A verified licence. Entitlements are separate on purpose:
 *
 * - use:      perpetual. The licensee may run every version released while their
 *             updates entitlement was active, forever. Nothing ever switches off.
 * - updates:  feature and compatibility releases published up to updates_until.
 * - security: security fixes published up to security_until (may outlast updates).
 * - support:  help from the vendor until support_until.
 * - modules:  licensed optional modules (perpetual, like `use`). "*" = all.
 */
final class Licence
{
    /**
     * @param  list<string>  $modules
     * @param  list<string>  $domains
     */
    public function __construct(
        public readonly string $id,
        public readonly string $keyId,
        public readonly string $licensee,
        public readonly string $edition,
        public readonly CarbonImmutable $issuedAt,
        public readonly CarbonImmutable $updatesUntil,
        public readonly CarbonImmutable $securityUntil,
        public readonly CarbonImmutable $supportUntil,
        public readonly array $modules,
        public readonly array $domains,
    ) {}

    public function updatesActive(?CarbonImmutable $at = null): bool
    {
        return ($at ?? CarbonImmutable::now())->lessThanOrEqualTo($this->updatesUntil->endOfDay());
    }

    public function securityActive(?CarbonImmutable $at = null): bool
    {
        return ($at ?? CarbonImmutable::now())->lessThanOrEqualTo($this->securityUntil->endOfDay());
    }

    public function supportActive(?CarbonImmutable $at = null): bool
    {
        return ($at ?? CarbonImmutable::now())->lessThanOrEqualTo($this->supportUntil->endOfDay());
    }

    public function coversModule(string $moduleId): bool
    {
        return in_array('*', $this->modules, true) || in_array($moduleId, $this->modules, true);
    }

    /**
     * May this licence install a release published on $releasedAt?
     * Security releases are allowed until security_until, everything else until updates_until.
     */
    public function coversRelease(CarbonImmutable $releasedAt, bool $security): bool
    {
        $until = $security ? max($this->securityUntil, $this->updatesUntil) : $this->updatesUntil;

        return $releasedAt->lessThanOrEqualTo($until->endOfDay());
    }

    /** Domain check: empty list = any domain; local development hosts are always allowed. */
    public function allowsHost(string $host): bool
    {
        $host = strtolower(rtrim($host, '.'));
        if ($this->domains === [] || in_array($host, ['localhost', '127.0.0.1', '::1'], true) || preg_match('/\.(test|localhost|local)$/', $host)) {
            return true;
        }
        foreach ($this->domains as $domain) {
            $domain = strtolower($domain);
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }
}
