<?php

namespace App\Platform\Updates;

use App\Platform\Licensing\LicenceManager;
use App\Platform\Licensing\SignatureVerifier;
use App\Platform\Settings\SettingsRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Reads the vendor's signed release feed.
 *
 * Feed format (same envelope as licences):
 *   {"key_id": "...", "payload": "<base64 JSON>", "signature": "<base64 Ed25519>"}
 * Payload:
 *   {"format": 1, "releases": [{"version": "1.2.3", "released_at": "2027-02-01",
 *     "security": false, "requires": {"php": "8.3", "from": "1.0.0"},
 *     "package": {"url": "https://…/atlas-1.2.3.zip", "sha256": "…", "size": 12345},
 *     "notes": "…"}]}
 *
 * The package hash is covered by the feed signature, so a package is trusted only
 * if its SHA-256 matches the signed feed.
 */
class ReleaseFeed
{
    public function __construct(
        private readonly SignatureVerifier $verifier,
        private readonly LicenceManager $licences,
    ) {}

    public function configured(): bool
    {
        return (string) config('updates.feed_url') !== '';
    }

    /** @return list<Release> newest first */
    public function releases(): array
    {
        $source = (string) config('updates.feed_url');
        if ($source === '') {
            throw new UpdateException('No update feed is configured (UPDATES_FEED_URL).');
        }

        $raw = str_starts_with($source, 'https://') || str_starts_with($source, 'http://')
            ? $this->fetch($source)
            : (is_file($source) ? (string) file_get_contents($source) : throw new UpdateException('The update feed file does not exist.'));

        return $this->parse($raw);
    }

    /** @return list<Release> */
    public function parse(string $raw): array
    {
        try {
            $envelope = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
            $payload = base64_decode((string) ($envelope['payload'] ?? ''), true);
            $signature = base64_decode((string) ($envelope['signature'] ?? ''), true);
        } catch (Throwable) {
            throw new UpdateException('The update feed is not valid.');
        }
        if ($payload === false || $signature === false || ! $this->verifier->verify($payload, $signature, (string) ($envelope['key_id'] ?? ''))) {
            throw new UpdateException('The update feed signature is not valid. Updates are disabled until a correctly signed feed is available.');
        }

        $data = json_decode($payload, true);
        if (! is_array($data) || ($data['format'] ?? null) !== 1) {
            throw new UpdateException('Unsupported update feed format.');
        }

        $releases = [];
        foreach ((array) ($data['releases'] ?? []) as $r) {
            if (! preg_match('/^\d+\.\d+\.\d+$/', (string) ($r['version'] ?? '')) || ! preg_match('/^[a-f0-9]{64}$/', (string) ($r['package']['sha256'] ?? ''))) {
                continue;
            }
            $releases[] = new Release(
                version: $r['version'],
                releasedAt: CarbonImmutable::parse((string) $r['released_at']),
                security: (bool) ($r['security'] ?? false),
                requiresPhp: (string) ($r['requires']['php'] ?? '8.3'),
                minimumFrom: (string) ($r['requires']['from'] ?? '0.0.0'),
                packageUrl: (string) $r['package']['url'],
                sha256: $r['package']['sha256'],
                size: (int) ($r['package']['size'] ?? 0),
                notes: mb_substr((string) ($r['notes'] ?? ''), 0, 5000),
            );
        }
        usort($releases, fn (Release $a, Release $b) => version_compare($b->version, $a->version));

        return $releases;
    }

    /** Downloads a package to $target, sending the licence so the server can authorise it. */
    public function download(Release $release, string $target): void
    {
        $url = $release->packageUrl;
        if (! str_starts_with($url, 'https://') && ! str_starts_with($url, 'http://')) {
            // Local package (offline updates, tests).
            if (! is_file($url) || ! copy($url, $target)) {
                throw new UpdateException('The update package could not be read.');
            }

            return;
        }
        if (! str_starts_with($url, 'https://')) {
            throw new UpdateException('Update packages must be downloaded over HTTPS.');
        }

        $response = Http::withHeaders($this->authHeaders())->timeout(300)->sink($target)->get($url);
        if (! $response->successful()) {
            @unlink($target);
            throw new UpdateException('Download failed (HTTP '.$response->status().'). Check that your licence covers this release.');
        }
    }

    private function fetch(string $url): string
    {
        if (! str_starts_with($url, 'https://')) {
            throw new UpdateException('The update feed must use HTTPS.');
        }
        $response = Http::withHeaders($this->authHeaders())->timeout(20)->get($url);
        if (! $response->successful()) {
            throw new UpdateException('Could not reach the update server (HTTP '.$response->status().').');
        }

        return $response->body();
    }

    private function authHeaders(): array
    {
        $document = $this->licences->current() ? (string) app(SettingsRepository::class)->get(LicenceManager::SETTING) : '';

        return array_filter([
            'Accept' => 'application/json',
            'X-Platform-Version' => (string) config('product.platform.version'),
            // The licence document is signed by the vendor; the server verifies it. It contains no secret.
            'Authorization' => $document !== '' ? 'Licence '.base64_encode($document) : null,
        ]);
    }
}
