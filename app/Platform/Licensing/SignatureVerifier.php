<?php

namespace App\Platform\Licensing;

/**
 * Ed25519 (libsodium) verification against the vendor's public keyring.
 *
 * Only PUBLIC keys ship with the platform (config/licensing.php). The signing
 * keys live with the licence server and are never part of a distribution.
 * Used for licences and for update packages.
 */
class SignatureVerifier
{
    /** @param  array<string, string>  $keyring  key_id => base64 public key */
    public function __construct(private readonly array $keyring) {}

    public static function fromConfig(): self
    {
        return new self((array) config('licensing.public_keys', []));
    }

    public function hasKey(string $keyId): bool
    {
        return $this->publicKey($keyId) !== null;
    }

    public function verify(string $message, string $signature, string $keyId): bool
    {
        $publicKey = $this->publicKey($keyId);
        if ($publicKey === null || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return false;
        }

        try {
            return sodium_crypto_sign_verify_detached($signature, $message, $publicKey);
        } catch (\SodiumException) {
            return false;
        }
    }

    private function publicKey(string $keyId): ?string
    {
        $encoded = $this->keyring[$keyId] ?? null;
        if (! is_string($encoded)) {
            return null;
        }
        $key = base64_decode($encoded, true);

        return $key !== false && strlen($key) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES ? $key : null;
    }
}
