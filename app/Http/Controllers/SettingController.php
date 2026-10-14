<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Services\AiService;
use App\Services\TurnstileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Plain (non-secret) keys saved from the form.
     *
     * @var list<string>
     */
    protected const PLAIN_KEYS = [
        'ai_provider',
        'gemini_model',
        'openai_model',
        'claude_model',
        'local_llm_url',
        'local_llm_model',
        'turnstile_site_key',
    ];

    /**
     * Display the settings form.
     */
    public function index(Request $request, TurnstileService $turnstile): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        $settings = Arr::except(Setting::allSettings(), Setting::SECRET_KEYS);

        return view('admin.settings.index', [
            'settings' => $settings,
            'providers' => AiService::PROVIDERS,
            'secretHints' => collect(Setting::SECRET_KEYS)->mapWithKeys(fn (string $key): array => [$key => Setting::maskedHint($key)])->all(),
            'turnstileEnabled' => $turnstile->isEnabled(),
            'lastUpdate' => AuditLog::with('user')->where('action', 'settings_updated')->latest('id')->first(),
        ]);
    }

    /**
     * Update application and AI settings.
     */
    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $before = Setting::allSettings();
        $clearing = (array) ($validated['clear_secrets'] ?? []);

        foreach (self::PLAIN_KEYS as $key) {
            if (array_key_exists($key, $validated)) {
                Setting::set($key, $validated[$key]);
            }
        }
        Setting::set('turnstile_enabled', $request->boolean('turnstile_enabled') ? '1' : '0');

        // Secrets: a blank field keeps the saved value; an explicit "remove" clears it.
        foreach (Setting::SECRET_KEYS as $key) {
            if (filled($validated[$key] ?? null)) {
                Setting::set($key, $validated[$key]);
            } elseif (in_array($key, $clearing, true)) {
                Setting::forget($key);
            }
        }

        $after = Setting::allSettings();
        $changed = collect(array_unique([...array_keys($before), ...array_keys($after)]))
            ->filter(fn (string $key): bool => ($before[$key] ?? null) !== ($after[$key] ?? null))
            ->values()
            ->all();

        AuditLog::record(
            action: 'settings_updated',
            description: "Updated system settings (active AI: {$validated['ai_provider']})",
            properties: ['changed_keys' => $changed],
            user: $request->user(),
        );

        return redirect()
            ->route('settings.index')
            ->with('success', $changed ? 'Settings saved ('.count($changed).' changed).' : 'Settings saved. Nothing changed.');
    }

    /**
     * Test the connection to an AI provider using unsaved form values where given.
     */
    public function testAi(Request $request, AiService $aiService): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $provider = $request->string('provider')->value() ?: Setting::get('ai_provider', 'gemini');

        if (! array_key_exists($provider, AiService::PROVIDERS)) {
            return response()->json(['success' => false, 'message' => 'Unknown AI provider.'], 422);
        }

        // Blank fields fall back to the saved values inside AiService.
        $overrides = array_filter(
            $request->only(['gemini_api_key', 'gemini_model', 'openai_api_key', 'openai_model', 'claude_api_key', 'claude_model', 'local_llm_url', 'local_llm_model', 'local_llm_api_key']),
            fn (mixed $value): bool => filled($value)
        );

        return response()->json($aiService->testConnection($provider, $overrides));
    }
}
