<?php

namespace App\Platform\Updates;

use App\Platform\Licensing\LicenceManager;
use App\Platform\Settings\SettingsRepository;

/**
 * Decides whether a release may be installed, and whether it may be installed
 * without an administrator approving it.
 */
class UpdatePolicy
{
    public const SETTING = 'updates.auto_apply';

    public const MODES = ['none', 'security', 'patch'];

    public function __construct(
        private readonly LicenceManager $licences,
        private readonly SettingsRepository $settings,
    ) {}

    public function autoApplyMode(): string
    {
        $mode = (string) ($this->settings->get(self::SETTING) ?? config('updates.auto_apply', 'none'));

        return in_array($mode, self::MODES, true) ? $mode : 'none';
    }

    public function setAutoApplyMode(string $mode): void
    {
        if (! in_array($mode, self::MODES, true)) {
            throw new \InvalidArgumentException("Unknown update mode [{$mode}].");
        }
        $this->settings->set(self::SETTING, $mode, 'string', 'updates');
    }

    /**
     * @return array{installable: bool, type: string, reasons: list<string>, automatic: bool}
     */
    public function evaluate(Release $release, string $installed): array
    {
        $type = $release->typeFrom($installed);
        $reasons = [];

        if (! $release->isNewerThan($installed)) {
            $reasons[] = 'Not newer than the installed version.';
        }
        if (version_compare(PHP_VERSION, $release->requiresPhp, '<')) {
            $reasons[] = "Requires PHP {$release->requiresPhp} (this server runs ".PHP_VERSION.').';
        }
        if (version_compare(Release::normalize($installed), $release->minimumFrom, '<')) {
            $reasons[] = "Upgrade to {$release->minimumFrom} first; this release cannot be installed from {$installed}.";
        }

        if ($this->licences->enforced()) {
            $licence = $this->licences->current();
            if (! $licence) {
                $reasons[] = 'A licence with an active updates entitlement is required to download releases.';
            } elseif (! $licence->coversRelease($release->releasedAt, $release->security)) {
                $reasons[] = $release->security
                    ? 'Published after your security-fix entitlement ended ('.$licence->securityUntil->toDateString().').'
                    : 'Published after your updates entitlement ended ('.$licence->updatesUntil->toDateString().'). Your current version keeps working.';
            }
        }

        $installable = $reasons === [];
        $mode = $this->autoApplyMode();
        $automatic = $installable && $type === Release::PATCH && (
            ($mode === 'patch') || ($mode === 'security' && $release->security)
        );

        return ['installable' => $installable, 'type' => $type, 'reasons' => $reasons, 'automatic' => $automatic];
    }
}
