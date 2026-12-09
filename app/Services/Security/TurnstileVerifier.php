<?php

namespace App\Services\Security;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Server-side verification of Cloudflare Turnstile tokens.
 *
 * Turnstile is enabled only when both the site key and the secret are
 * configured. When enabled, a missing or invalid token is always rejected;
 * there is no client-controlled bypass value.
 */
class TurnstileVerifier
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function enabled(): bool
    {
        return filled(config('services.turnstile.sitekey')) && filled(config('services.turnstile.secret'));
    }

    public function siteKey(): ?string
    {
        return config('services.turnstile.sitekey');
    }

    /**
     * True when the request may proceed: Turnstile is disabled, or the token verifies.
     */
    public function passes(?string $token, ?string $remoteIp = null): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        if (blank($token)) {
            return false;
        }

        try {
            $result = Http::asForm()->timeout(10)->post(self::VERIFY_URL, array_filter([
                'secret' => config('services.turnstile.secret'),
                'response' => $token,
                'remoteip' => $remoteIp,
            ]))->json();

            return ($result['success'] ?? false) === true;
        } catch (\Throwable $e) {
            Log::warning('Turnstile verification request failed', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
