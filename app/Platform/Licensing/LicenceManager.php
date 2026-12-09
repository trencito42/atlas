<?php

namespace App\Platform\Licensing;

use App\Platform\Settings\SettingsRepository;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Stores, verifies and reports on the installation's licence.
 *
 * Licence file format (what the customer pastes in Admin → System → License):
 *
 *   {"key_id": "...", "payload": "<base64 of the licence JSON>", "signature": "<base64 Ed25519 signature of the decoded payload bytes>"}
 *
 * Verification is offline. Nothing here ever disables a running community:
 * a missing, invalid or expired licence only affects enabling licensed modules,
 * downloading updates and support status.
 */
class LicenceManager
{
    public const SETTING = 'licensing.document';

    private bool $loaded = false;

    private ?Licence $licence = null;

    private ?string $error = null;

    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly SignatureVerifier $verifier,
    ) {}

    public function current(): ?Licence
    {
        $this->load();

        return $this->licence;
    }

    /** Why the stored licence is unusable (null when there is none or it is valid). */
    public function error(): ?string
    {
        $this->load();

        return $this->error;
    }

    public function enforced(): bool
    {
        return (bool) config('licensing.enforce', true);
    }

    /** Verify and store a licence document. Throws InvalidLicence with a readable reason. */
    public function install(string $document): Licence
    {
        $licence = $this->parse($document);
        $this->settings->set(self::SETTING, trim($document), 'string', 'licensing');
        $this->loaded = false;

        return $licence;
    }

    public function remove(): void
    {
        $this->settings->forget(self::SETTING);
        $this->loaded = false;
    }

    public function parse(string $document): Licence
    {
        try {
            $envelope = json_decode(trim($document), true, 8, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw new InvalidLicence('This is not a licence file (expected JSON).');
        }
        if (! is_array($envelope) || ! isset($envelope['key_id'], $envelope['payload'], $envelope['signature'])) {
            throw new InvalidLicence('The licence file is incomplete: key_id, payload and signature are required.');
        }

        $keyId = (string) $envelope['key_id'];
        if (! $this->verifier->hasKey($keyId)) {
            throw new InvalidLicence("The licence was signed with an unknown key ({$keyId}). Update the platform or contact the vendor.");
        }
        $payload = base64_decode((string) $envelope['payload'], true);
        $signature = base64_decode((string) $envelope['signature'], true);
        if ($payload === false || $signature === false || ! $this->verifier->verify($payload, $signature, $keyId)) {
            throw new InvalidLicence('The licence signature is not valid. The file may have been edited or damaged.');
        }

        try {
            $data = json_decode($payload, true, 16, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw new InvalidLicence('The licence payload is not valid JSON.');
        }
        if (($data['format'] ?? null) !== 1) {
            throw new InvalidLicence('This licence format is not supported by this version.');
        }

        try {
            $issued = CarbonImmutable::parse((string) $data['issued_at']);
            $updates = CarbonImmutable::parse((string) $data['entitlements']['updates_until']);
            $security = CarbonImmutable::parse((string) ($data['entitlements']['security_until'] ?? $data['entitlements']['updates_until']));
            $support = CarbonImmutable::parse((string) ($data['entitlements']['support_until'] ?? $data['entitlements']['updates_until']));
        } catch (Throwable) {
            throw new InvalidLicence('The licence dates are missing or invalid.');
        }

        return new Licence(
            id: (string) ($data['licence_id'] ?? ''),
            keyId: $keyId,
            licensee: (string) ($data['licensee'] ?? ''),
            edition: (string) ($data['edition'] ?? 'pro'),
            issuedAt: $issued,
            updatesUntil: $updates,
            securityUntil: $security,
            supportUntil: $support,
            modules: array_values(array_map('strval', (array) ($data['entitlements']['modules'] ?? []))),
            domains: array_values(array_map('strval', (array) ($data['domains'] ?? []))),
        );
    }

    /** Summary for the Admin CP and System health. */
    public function status(): array
    {
        $licence = $this->current();
        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);

        return [
            'state' => $licence ? 'valid' : ($this->error() ? 'invalid' : 'none'),
            'error' => $this->error(),
            'licence' => $licence,
            'updates' => $licence?->updatesActive() ?? false,
            'security' => $licence?->securityActive() ?? false,
            'support' => $licence?->supportActive() ?? false,
            'domain_ok' => $licence ? $licence->allowsHost($host) : true,
            'host' => $host,
            'enforced' => $this->enforced(),
        ];
    }

    private function load(): void
    {
        if ($this->loaded) {
            return;
        }
        $this->loaded = true;
        $this->licence = null;
        $this->error = null;

        $document = $this->settings->get(self::SETTING);
        if (! is_string($document) || trim($document) === '') {
            return;
        }
        try {
            $this->licence = $this->parse($document);
        } catch (InvalidLicence $e) {
            $this->error = $e->getMessage();
        }
    }
}
