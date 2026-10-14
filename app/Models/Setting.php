<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

#[Fillable([
    'key',
    'value',
])]
class Setting extends Model
{
    use HasFactory;

    /**
     * Settings holding credentials: encrypted at rest and never rendered back to the browser.
     *
     * @var list<string>
     */
    public const SECRET_KEYS = [
        'gemini_api_key',
        'openai_api_key',
        'claude_api_key',
        'local_llm_api_key',
        'turnstile_secret_key',
    ];

    /**
     * Container key for the per-request cache of decrypted values.
     */
    protected const CACHE_BINDING = 'settings.decrypted';

    /**
     * Retrieve a configuration value by key.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $settings = static::allSettings();

        return array_key_exists($key, $settings) && $settings[$key] !== null && $settings[$key] !== ''
            ? $settings[$key]
            : $default;
    }

    /**
     * Set/update a configuration value by key.
     */
    public static function set(string $key, mixed $value): static
    {
        $value = is_array($value) ? json_encode($value) : $value;

        if (static::isSecret($key) && filled($value)) {
            $value = Crypt::encryptString((string) $value);
        }

        static::flushCache();

        return static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * Remove a stored value.
     */
    public static function forget(string $key): void
    {
        static::where('key', $key)->delete();
        static::flushCache();
    }

    /**
     * Get all settings as a decrypted key-value dictionary.
     *
     * @return array<string, mixed>
     */
    public static function allSettings(): array
    {
        if (! app()->bound(self::CACHE_BINDING)) {
            app()->instance(self::CACHE_BINDING, static::pluck('value', 'key')
                ->map(fn (mixed $value, string $key): mixed => static::isSecret($key) ? static::decrypt($value) : $value)
                ->all());
        }

        return app(self::CACHE_BINDING);
    }

    /**
     * Determine whether the key holds a credential.
     */
    public static function isSecret(string $key): bool
    {
        return in_array($key, self::SECRET_KEYS, true);
    }

    /**
     * Masked hint for a saved secret, e.g. "•••• 9f3a", or null when nothing is saved.
     */
    public static function maskedHint(string $key): ?string
    {
        $value = (string) static::get($key, '');

        return $value === '' ? null : '•••• '.mb_substr($value, -4);
    }

    /**
     * Clear the per-request cache (used after direct database changes and in tests).
     */
    public static function flushCache(): void
    {
        app()->forgetInstance(self::CACHE_BINDING);
    }

    /**
     * Decrypt a stored secret, tolerating legacy plaintext values.
     */
    protected static function decrypt(mixed $value): mixed
    {
        if (blank($value)) {
            return $value;
        }

        try {
            return Crypt::decryptString((string) $value);
        } catch (DecryptException) {
            return $value;
        }
    }
}
