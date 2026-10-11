<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\SdgGoals;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiService
{
    /**
     * Supported AI providers.
     */
    public const PROVIDERS = [
        'gemini' => 'Google Gemini',
        'openai' => 'OpenAI',
        'claude' => 'Anthropic Claude',
        'local_llm' => 'Local LLM (Ollama / vLLM / LM Studio)',
    ];

    /**
     * Suggest SDG goals for a given activity title and description.
     *
     * @return array{success: bool, provider: string, suggested_sdgs: list<int>, reasons: array<int, string>, message?: string, fallback_used: bool}
     */
    public function suggestSdgGoals(string $title, string $description): array
    {
        $provider = Setting::get('ai_provider', 'gemini');

        try {
            $result = match ($provider) {
                'gemini' => $this->callGemini($title, $description),
                'openai' => $this->callOpenAi($title, $description),
                'claude' => $this->callClaude($title, $description),
                'local_llm' => $this->callLocalLlm($title, $description),
                default => null,
            };

            if (! empty($result['suggested_sdgs'])) {
                $ids = array_values(array_unique(array_map('intval', $result['suggested_sdgs'])));

                return [
                    'success' => true,
                    'provider' => $provider,
                    'sdg_ids' => $ids,
                    'suggested_sdgs' => $ids,
                    'reasons' => $result['reasons'] ?? [],
                    'suggestions' => SdgGoals::findMany($ids),
                    'fallback_used' => false,
                ];
            }
        } catch (Exception $e) {
            Log::warning("AI SDG Classification failed for provider [{$provider}]: ".$e->getMessage());
        }

        // Fallback to intelligent keyword heuristic
        $heuristic = SdgGoals::suggestByKeywords($title.' '.$description);
        $suggestedIds = array_values(array_map('intval', array_keys($heuristic)));

        // If even heuristic found nothing, default to SDG 4 (Quality Education) or SDG 17 (Partnerships) as university defaults
        if (empty($suggestedIds)) {
            $suggestedIds = [4, 17];
            $heuristic = [
                4 => 'Academic and university initiative contribution',
                17 => 'Partnership and institutional engagement',
            ];
        }

        return [
            'success' => true,
            'provider' => $provider.' (Heuristic Fallback)',
            'sdg_ids' => $suggestedIds,
            'suggested_sdgs' => $suggestedIds,
            'reasons' => $heuristic,
            'suggestions' => SdgGoals::findMany($suggestedIds),
            'fallback_used' => true,
        ];
    }

    /**
     * Test connection to the selected AI provider.
     *
     * @param  array<string, mixed>  $config
     * @return array{success: bool, message: string}
     */
    public function testConnection(string $provider, array $config = []): array
    {
        try {
            return match ($provider) {
                'gemini' => $this->testGemini($config),
                'openai' => $this->testOpenAi($config),
                'claude' => $this->testClaude($config),
                'local_llm' => $this->testLocalLlm($config),
                default => ['success' => false, 'message' => "Unsupported provider '{$provider}'."],
            };
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Connection error: '.$e->getMessage()];
        }
    }

    /**
     * Call Google Gemini API.
     *
     * @return array{suggested_sdgs: list<int>, reasons: array<int, string>}|null
     */
    protected function callGemini(string $title, string $description): ?array
    {
        $apiKey = Setting::get('gemini_api_key', config('services.gemini.key'));
        if (blank($apiKey)) {
            return null;
        }

        $model = Setting::get('gemini_model', 'gemini-1.5-flash');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        $prompt = $this->buildPrompt($title, $description);

        $response = Http::timeout(12)->post($endpoint, [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.2,
                'responseMimeType' => 'application/json',
            ],
        ]);

        if (! $response->successful()) {
            throw new Exception('Gemini API returned status '.$response->status().': '.$response->body());
        }

        $body = $response->json();
        $text = $body['candidates'][0]['content']['parts'][0]['text'] ?? '';

        return $this->parseJsonResponse($text);
    }

    /**
     * Call OpenAI Chat Completions API.
     *
     * @return array{suggested_sdgs: list<int>, reasons: array<int, string>}|null
     */
    protected function callOpenAi(string $title, string $description): ?array
    {
        $apiKey = Setting::get('openai_api_key', config('services.openai.key'));
        if (blank($apiKey)) {
            return null;
        }

        $model = Setting::get('openai_model', 'gpt-4o-mini');
        $endpoint = 'https://api.openai.com/v1/chat/completions';

        $prompt = $this->buildPrompt($title, $description);

        $response = Http::timeout(12)->withToken($apiKey)->post($endpoint, [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'You are an expert on UN Sustainable Development Goals. Output only valid JSON.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'response_format' => ['type' => 'json_object'],
            'temperature' => 0.2,
        ]);

        if (! $response->successful()) {
            throw new Exception('OpenAI API returned status '.$response->status().': '.$response->body());
        }

        $text = $response->json('choices.0.message.content');

        return $this->parseJsonResponse($text);
    }

    /**
     * Call Anthropic Claude API.
     *
     * @return array{suggested_sdgs: list<int>, reasons: array<int, string>}|null
     */
    protected function callClaude(string $title, string $description): ?array
    {
        $apiKey = Setting::get('claude_api_key', config('services.claude.key'));
        if (blank($apiKey)) {
            return null;
        }

        $model = Setting::get('claude_model', 'claude-3-5-haiku-latest');
        $endpoint = 'https://api.anthropic.com/v1/messages';

        $prompt = $this->buildPrompt($title, $description);

        $response = Http::timeout(12)->withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])->post($endpoint, [
            'model' => $model,
            'max_tokens' => 1000,
            'messages' => [
                ['role' => 'user', 'content' => $prompt."\nRespond ONLY with a JSON object."],
            ],
        ]);

        if (! $response->successful()) {
            throw new Exception('Claude API returned status '.$response->status().': '.$response->body());
        }

        $text = $response->json('content.0.text');

        return $this->parseJsonResponse($text);
    }

    /**
     * Call Local LLM / Ollama OpenAI-compatible endpoint.
     *
     * @return array{suggested_sdgs: list<int>, reasons: array<int, string>}|null
     */
    protected function callLocalLlm(string $title, string $description): ?array
    {
        $baseUrl = rtrim(Setting::get('local_llm_url', 'http://localhost:11434/v1'), '/');
        $model = Setting::get('local_llm_model', 'llama3');
        $apiKey = Setting::get('local_llm_api_key', 'ollama');

        $endpoint = "{$baseUrl}/chat/completions";
        $prompt = $this->buildPrompt($title, $description);

        $req = Http::timeout(15);
        if ($apiKey) {
            $req = $req->withToken($apiKey);
        }

        $response = $req->post($endpoint, [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'You are an SDG classification AI. Output strictly a JSON object.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.2,
        ]);

        if (! $response->successful()) {
            throw new Exception('Local LLM returned status '.$response->status().': '.$response->body());
        }

        $text = $response->json('choices.0.message.content');

        return $this->parseJsonResponse($text);
    }

    /**
     * Build the structured classification prompt.
     */
    protected function buildPrompt(string $title, string $description): string
    {
        $goalsList = '';
        foreach (SdgGoals::all() as $id => $goal) {
            $goalsList .= "- SDG {$id}: {$goal['title']}\n";
        }

        return <<<PROMPT
Given the following university activity, analyze its title and description, and identify which United Nations Sustainable Development Goals (SDGs 1 to 17) it contributes to:

Activity Title: "{$title}"
Activity Description: "{$description}"

Available Goals:
{$goalsList}

Return a valid JSON object in this exact schema:
{
  "suggested_sdgs": [number, number, ...],
  "reasons": {
    "1": "Brief explanation for SDG 1",
    "7": "Brief explanation for SDG 7"
  }
}
Only include numbers between 1 and 17. Include 1 to 4 of the most relevant goals.
PROMPT;
    }

    /**
     * Parse and validate JSON returned by LLM.
     *
     * @return array{suggested_sdgs: list<int>, reasons: array<int, string>}|null
     */
    protected function parseJsonResponse(?string $jsonText): ?array
    {
        if (blank($jsonText)) {
            return null;
        }

        // Clean any markdown code fences like ```json ... ```
        $clean = preg_replace('/^```(?:json)?\s*/i', '', trim($jsonText));
        $clean = preg_replace('/\s*```$/', '', $clean);

        $data = json_decode($clean, true);
        if (! is_array($data) || empty($data['suggested_sdgs'])) {
            return null;
        }

        $validIds = [];
        foreach ((array) $data['suggested_sdgs'] as $id) {
            $intId = (int) $id;
            if ($intId >= 1 && $intId <= 17) {
                $validIds[] = $intId;
            }
        }

        $reasons = [];
        if (! empty($data['reasons']) && is_array($data['reasons'])) {
            foreach ($data['reasons'] as $k => $v) {
                $intK = (int) $k;
                if ($intK >= 1 && $intK <= 17) {
                    $reasons[$intK] = (string) $v;
                }
            }
        }

        return [
            'suggested_sdgs' => array_values(array_unique($validIds)),
            'reasons' => $reasons,
        ];
    }

    /**
     * Test Gemini endpoint.
     */
    protected function testGemini(array $config): array
    {
        $key = $config['gemini_api_key'] ?? Setting::get('gemini_api_key');
        if (blank($key)) {
            return ['success' => false, 'message' => 'Gemini API Key is empty.'];
        }

        $model = $config['gemini_model'] ?? Setting::get('gemini_model', 'gemini-1.5-flash');
        $response = Http::timeout(6)->get("https://generativelanguage.googleapis.com/v1beta/models/{$model}?key={$key}");

        return $response->successful()
            ? ['success' => true, 'message' => "Successfully connected to Google Gemini ({$model})!"]
            : ['success' => false, 'message' => 'Gemini connection failed: '.$response->body()];
    }

    /**
     * Test OpenAI endpoint.
     */
    protected function testOpenAi(array $config): array
    {
        $key = $config['openai_api_key'] ?? Setting::get('openai_api_key');
        if (blank($key)) {
            return ['success' => false, 'message' => 'OpenAI API Key is empty.'];
        }

        $response = Http::timeout(6)->withToken($key)->get('https://api.openai.com/v1/models');

        return $response->successful()
            ? ['success' => true, 'message' => 'Successfully connected to OpenAI API!']
            : ['success' => false, 'message' => 'OpenAI connection failed: '.$response->body()];
    }

    /**
     * Test Claude endpoint.
     */
    protected function testClaude(array $config): array
    {
        $key = $config['claude_api_key'] ?? Setting::get('claude_api_key');
        if (blank($key)) {
            return ['success' => false, 'message' => 'Claude API Key is empty.'];
        }

        $response = Http::timeout(6)->withHeaders([
            'x-api-key' => $key,
            'anthropic-version' => '2023-06-01',
        ])->get('https://api.anthropic.com/v1/models');

        return $response->successful()
            ? ['success' => true, 'message' => 'Successfully connected to Anthropic Claude API!']
            : ['success' => false, 'message' => 'Claude connection failed: '.$response->body()];
    }

    /**
     * Test Local LLM endpoint.
     */
    protected function testLocalLlm(array $config): array
    {
        $baseUrl = rtrim($config['local_llm_url'] ?? Setting::get('local_llm_url', 'http://localhost:11434/v1'), '/');
        $response = Http::timeout(5)->get("{$baseUrl}/models");

        return $response->successful()
            ? ['success' => true, 'message' => "Successfully connected to Local LLM at {$baseUrl}!"]
            : ['success' => false, 'message' => "Could not connect to Local LLM at {$baseUrl}. Is Ollama/server running?"];
    }
}
