<?php

namespace App\Services;

use App\Models\Setting;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileService
{
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /**
     * Determine if Cloudflare Turnstile verification is actively enabled.
     */
    public function isEnabled(): bool
    {
        $settingValue = Setting::get('turnstile_enabled');

        if ($settingValue !== null) {
            $enabled = filter_var($settingValue, FILTER_VALIDATE_BOOLEAN);
        } else {
            $enabled = (bool) config('services.turnstile.enabled', false);
        }

        if (! $enabled) {
            return false;
        }

        return ! empty($this->getSiteKey()) && ! empty($this->getSecretKey());
    }

    /**
     * Get the Turnstile public site key.
     */
    public function getSiteKey(): string
    {
        $key = Setting::get('turnstile_site_key');

        return ! empty($key) ? (string) $key : (string) config('services.turnstile.key', '');
    }

    /**
     * Get the Turnstile private secret key.
     */
    public function getSecretKey(): string
    {
        $secret = Setting::get('turnstile_secret_key');

        return ! empty($secret) ? (string) $secret : (string) config('services.turnstile.secret', '');
    }

    /**
     * Verify a Turnstile response token with Cloudflare.
     */
    public function verify(?string $token, ?string $ip = null): bool
    {
        if (! $this->isEnabled()) {
            return true;
        }

        // Handle automated testing environment
        if (app()->environment('testing')) {
            if ($token === 'mock-turnstile-fail') {
                return false;
            }

            if ($token === 'mock-turnstile-pass' || config('services.turnstile.mock_testing', true)) {
                return true;
            }
        }

        if (blank($token)) {
            return false;
        }

        try {
            $payload = [
                'secret' => $this->getSecretKey(),
                'response' => $token,
            ];

            if ($ip) {
                $payload['remoteip'] = $ip;
            }

            $response = Http::asForm()
                ->timeout(6)
                ->post(self::VERIFY_URL, $payload);

            if (! $response->successful()) {
                Log::warning('Turnstile verification HTTP request failed: '.$response->body());

                return false;
            }

            $data = $response->json();

            return (bool) ($data['success'] ?? false);
        } catch (Exception $e) {
            Log::error('Turnstile verification exception: '.$e->getMessage());

            return false;
        }
    }
}
