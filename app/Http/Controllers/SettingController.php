<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Services\AiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Display the settings form.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdmin() || $request->user()->can('manage users'), 403);

        $settings = Setting::allSettings();

        return view('admin.settings.index', [
            'settings' => $settings,
            'providers' => AiService::PROVIDERS,
        ]);
    }

    /**
     * Update application and AI settings.
     */
    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->can('manage users'), 403);

        $validated = $request->validate([
            'ai_provider' => ['required', 'string', 'in:gemini,openai,claude,local_llm'],
            'gemini_api_key' => ['nullable', 'string', 'max:255'],
            'gemini_model' => ['nullable', 'string', 'max:100'],
            'openai_api_key' => ['nullable', 'string', 'max:255'],
            'openai_model' => ['nullable', 'string', 'max:100'],
            'claude_api_key' => ['nullable', 'string', 'max:255'],
            'claude_model' => ['nullable', 'string', 'max:100'],
            'local_llm_url' => ['nullable', 'string', 'max:255'],
            'local_llm_model' => ['nullable', 'string', 'max:100'],
            'local_llm_api_key' => ['nullable', 'string', 'max:255'],
            'turnstile_enabled' => ['nullable', 'boolean'],
            'turnstile_site_key' => ['nullable', 'string', 'max:255'],
            'turnstile_secret_key' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::set($key, $value);
        }

        Setting::set('turnstile_enabled', $request->boolean('turnstile_enabled') ? '1' : '0');

        AuditLog::record(
            action: 'settings_updated',
            description: "Updated system settings (Active AI: {$validated['ai_provider']})",
            user: $request->user(),
        );

        return redirect()
            ->route('settings.index')
            ->with('success', 'System AI settings updated successfully.');
    }

    /**
     * Test connection to an AI provider.
     */
    public function testAi(Request $request, AiService $aiService): JsonResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->can('manage users'), 403);

        $provider = $request->string('provider')->value() ?: Setting::get('ai_provider', 'gemini');

        $result = $aiService->testConnection($provider, $request->all());

        return response()->json($result);
    }
}
