<?php

namespace App\Rules;

use App\Services\TurnstileService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class TurnstileRule implements ValidationRule
{
    public function __construct(
        protected ?TurnstileService $turnstileService = null,
        protected ?string $ip = null
    ) {
        $this->turnstileService = $turnstileService ?? app(TurnstileService::class);
        $this->ip = $ip ?? request()->ip();
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->turnstileService->isEnabled()) {
            return;
        }

        $token = is_string($value) ? $value : null;

        if (! $this->turnstileService->verify($token, $this->ip)) {
            $fail('Cloudflare Turnstile security check failed. Please verify you are human and try again.');
        }
    }
}
