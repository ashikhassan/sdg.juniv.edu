<?php

namespace App\Http\Requests;

use App\Models\Setting;
use App\Services\AiService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ai_provider' => ['required', 'string', Rule::in(array_keys(AiService::PROVIDERS))],
            'gemini_api_key' => ['nullable', 'string', 'max:255'],
            'gemini_model' => ['nullable', 'string', 'max:100'],
            'openai_api_key' => ['nullable', 'string', 'max:255'],
            'openai_model' => ['nullable', 'string', 'max:100'],
            'claude_api_key' => ['nullable', 'string', 'max:255'],
            'claude_model' => ['nullable', 'string', 'max:100'],
            'local_llm_url' => ['nullable', 'url', 'max:255'],
            'local_llm_model' => ['nullable', 'string', 'max:100'],
            'local_llm_api_key' => ['nullable', 'string', 'max:255'],
            'turnstile_enabled' => ['nullable', 'boolean'],
            'turnstile_site_key' => ['nullable', 'string', 'max:255'],
            'turnstile_secret_key' => ['nullable', 'string', 'max:255'],
            'clear_secrets' => ['nullable', 'array'],
            'clear_secrets.*' => ['string', Rule::in(Setting::SECRET_KEYS)],
        ];
    }

    /**
     * Refuse to enable Turnstile without keys, which would lock everyone out of login.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->boolean('turnstile_enabled')) {
                    return;
                }

                $clearing = in_array('turnstile_secret_key', (array) $this->input('clear_secrets', []), true);
                $hasSiteKey = filled($this->input('turnstile_site_key')) || filled(config('services.turnstile.key'));
                $hasSecret = filled($this->input('turnstile_secret_key'))
                    || (! $clearing && (filled(Setting::get('turnstile_secret_key')) || filled(config('services.turnstile.secret'))));

                if (! $hasSiteKey || ! $hasSecret) {
                    $validator->errors()->add('turnstile_enabled', 'Turnstile needs both a site key and a secret key before it can be enabled, otherwise nobody can log in.');
                }
            },
        ];
    }

    /**
     * Custom attribute names for error messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'local_llm_url' => 'local LLM endpoint URL',
        ];
    }
}
