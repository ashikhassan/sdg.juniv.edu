<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Setting;
use App\Support\SdgGoals;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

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
     * Generate complete activity title, description, SDGs, and activity types from document, media, or link.
     *
     * @param  array{mime?: string, base64?: string, filename?: string}|null  $mediaFile
     * @return array{
     *     success: bool,
     *     provider: string,
     *     title: string,
     *     description: string,
     *     sdg_ids: list<int>,
     *     activity_types: list<string>,
     *     reasons: array<int, string>,
     *     suggestions: list<array<string, mixed>>,
     *     fallback_used: bool
     * }
     */
    public function generateActivityFromSource(
        ?string $extractedText,
        ?string $sourceUrl = null,
        ?array $mediaFile = null,
        ?string $hintTitle = null
    ): array {
        $provider = Setting::get('ai_provider', 'gemini');
        $prompt = $this->buildActivityGenerationPrompt($extractedText, $sourceUrl, $hintTitle);

        try {
            $result = match ($provider) {
                'gemini' => $this->generateActivityWithGemini($prompt, $mediaFile),
                'openai' => $this->generateActivityWithOpenAi($prompt, $mediaFile),
                'claude' => $this->generateActivityWithClaude($prompt, $mediaFile),
                'local_llm' => $this->generateActivityWithLocalLlm($prompt),
                default => null,
            };

            if (! empty($result['title']) && ! empty($result['description'])) {
                $sdgIds = array_values(array_unique(array_map('intval', $result['sdg_ids'] ?? [])));
                if (empty($sdgIds)) {
                    $sdgIds = [4, 17];
                }

                return [
                    'success' => true,
                    'provider' => $provider,
                    'title' => $result['title'],
                    'intro' => $result['intro'] ?? null,
                    'description' => $result['description'],
                    'tags' => $result['tags'] ?? [],
                    'sdg_ids' => $sdgIds,
                    'activity_types' => $result['activity_types'] ?? ['seminars'],
                    'reasons' => $result['reasons'] ?? [],
                    'suggestions' => SdgGoals::findMany($sdgIds),
                    'fallback_used' => false,
                ];
            }
        } catch (Exception $e) {
            Log::warning("AI Activity Generation failed for provider [{$provider}]: ".$e->getMessage());
        }

        // Fallback heuristic extraction
        $heuristic = $this->heuristicGenerateActivity($extractedText, $sourceUrl, $hintTitle);

        return [
            'success' => true,
            'provider' => $provider.' (Heuristic Fallback)',
            'title' => $heuristic['title'],
            'intro' => $heuristic['intro'],
            'description' => $heuristic['description'],
            'tags' => $heuristic['tags'],
            'sdg_ids' => $heuristic['sdg_ids'],
            'activity_types' => $heuristic['activity_types'],
            'reasons' => $heuristic['reasons'],
            'suggestions' => SdgGoals::findMany($heuristic['sdg_ids']),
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

    /**
     * Build prompt for generating activity title, description, SDGs, and activity types.
     */
    protected function buildActivityGenerationPrompt(?string $extractedText, ?string $sourceUrl, ?string $hintTitle): string
    {
        $goalsList = '';
        foreach (SdgGoals::all() as $id => $goal) {
            $goalsList .= "- SDG {$id}: {$goal['title']}\n";
        }

        $activityTypes = implode(', ', array_keys(Activity::ACTIVITY_TYPES));

        $contextParts = [];
        if (! empty($hintTitle)) {
            $contextParts[] = "Reference Document/Title Hint: {$hintTitle}";
        }
        if (! empty($sourceUrl)) {
            $contextParts[] = "Source Web Link: {$sourceUrl}";
        }
        if (! empty($extractedText)) {
            $truncatedText = Str::limit($extractedText, 8000, '... [truncated]');
            $contextParts[] = "Extracted Source Content:\n\"\"\"\n{$truncatedText}\n\"\"\"";
        }

        $context = implode("\n\n", $contextParts);

        return <<<PROMPT
You are a senior university sustainability and event documentation officer for Jahangirnagar University.
Analyze the provided document, link, or media source and generate a structured university activity record.

Source Information:
{$context}

Valid Activity Types (choose 1 to 3 that best match):
[{$activityTypes}]

Predefined Sustainability Tags (choose relevant ones, or suggest custom domain tags):
[Biodiversity, Campus life, Community, Education, Partnerships, Research]

Available UN Sustainable Development Goals:
{$goalsList}

Requirements:
1. "title": Create a compelling, professional, and clear university activity title (between 40 and 100 characters). Avoid generic phrases like "Document Overview".
2. "intro": Write a punchy 1 to 2 sentence introductory summary / lead (max 200 characters) capturing the essence of the activity.
3. "description": Write an articulate, comprehensive 2 to 3 paragraph description (150-300 words) summarizing the background, objectives, participants/organizers, core topics addressed, and societal/academic impact.
4. "tags": Choose 2 to 4 relevant tags from the Predefined Sustainability Tags list or domain-specific tags.
5. "activity_types": Select 1 to 3 matching activity types strictly from the provided valid activity types list.
6. "sdg_ids": Select 1 to 4 relevant UN SDG numbers (integers 1 to 17) directly supported by this activity.
7. "reasons": Provide a concise 1-sentence justification for each selected SDG goal number key.

Return strictly a valid JSON object in this exact structure:
{
  "title": "Title here",
  "intro": "Brief 1-2 sentence introduction summary...",
  "description": "Paragraph 1...\\n\\nParagraph 2...",
  "tags": ["Research", "Education", "Biodiversity"],
  "activity_types": ["seminars", "research activities"],
  "sdg_ids": [3, 4],
  "reasons": {
    "3": "Promotes public health awareness through academic research...",
    "4": "Enhances higher education curriculum and quality..."
  }
}
PROMPT;
    }

    /**
     * Parse and validate activity generation response from LLM.
     *
     * @return array{title: ?string, intro: ?string, description: ?string, tags: list<string>, sdg_ids: list<int>, activity_types: list<string>, reasons: array<int, string>}|null
     */
    protected function parseActivityGenerationResponse(?string $jsonText): ?array
    {
        if (blank($jsonText)) {
            return null;
        }

        $clean = trim($jsonText);
        if (str_contains($clean, '```')) {
            $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean);
            $clean = preg_replace('/\s*```$/', '', $clean);
            $clean = trim($clean);
        }

        $data = json_decode($clean, true);
        if (! is_array($data)) {
            return null;
        }

        $title = ! empty($data['title']) ? trim((string) $data['title']) : null;
        $intro = ! empty($data['intro']) ? trim((string) $data['intro']) : null;
        $description = ! empty($data['description']) ? trim((string) $data['description']) : null;

        $rawTags = (array) ($data['tags'] ?? []);
        $cleanTags = [];
        foreach ($rawTags as $tag) {
            $tagStr = trim((string) $tag);
            if (! empty($tagStr)) {
                $cleanTags[] = $tagStr;
            }
        }
        $tags = array_values(array_unique($cleanTags));

        $validIds = [];
        $rawSdgs = $data['sdg_ids'] ?? $data['suggested_sdgs'] ?? [];
        foreach ((array) $rawSdgs as $id) {
            $intId = (int) $id;
            if ($intId >= 1 && $intId <= 17) {
                $validIds[] = $intId;
            }
        }

        $validTypes = [];
        $allowedTypes = array_keys(Activity::ACTIVITY_TYPES);
        foreach ((array) ($data['activity_types'] ?? []) as $type) {
            $typeStr = strtolower(trim((string) $type));
            if (in_array($typeStr, $allowedTypes)) {
                $validTypes[] = $typeStr;
            } else {
                foreach ($allowedTypes as $allowed) {
                    if (str_contains($allowed, $typeStr) || str_contains($typeStr, $allowed)) {
                        $validTypes[] = $allowed;
                        break;
                    }
                }
            }
        }
        $validTypes = array_values(array_unique($validTypes));
        if (empty($validTypes)) {
            $validTypes = ['seminars'];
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
            'title' => $title,
            'intro' => $intro,
            'description' => $description,
            'tags' => $tags,
            'sdg_ids' => array_values(array_unique($validIds)),
            'activity_types' => $validTypes,
            'reasons' => $reasons,
        ];
    }

    /**
     * Generate activity using Google Gemini API.
     *
     * @param  array{mime?: string, base64?: string}|null  $mediaFile
     */
    protected function generateActivityWithGemini(string $prompt, ?array $mediaFile): ?array
    {
        $apiKey = Setting::get('gemini_api_key', config('services.gemini.key'));
        if (blank($apiKey)) {
            return null;
        }

        $model = Setting::get('gemini_model', 'gemini-1.5-flash');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        $parts = [];
        if (! empty($mediaFile['base64']) && ! empty($mediaFile['mime'])) {
            $parts[] = [
                'inlineData' => [
                    'mimeType' => $mediaFile['mime'],
                    'data' => $mediaFile['base64'],
                ],
            ];
        }
        $parts[] = ['text' => $prompt];

        $response = Http::timeout(25)->post($endpoint, [
            'contents' => [
                ['parts' => $parts],
            ],
            'generationConfig' => [
                'temperature' => 0.3,
                'responseMimeType' => 'application/json',
            ],
        ]);

        if (! $response->successful()) {
            throw new Exception('Gemini API error '.$response->status().': '.$response->body());
        }

        $body = $response->json();
        $text = $body['candidates'][0]['content']['parts'][0]['text'] ?? '';

        return $this->parseActivityGenerationResponse($text);
    }

    /**
     * Generate activity using OpenAI Chat Completions API.
     *
     * @param  array{mime?: string, base64?: string}|null  $mediaFile
     */
    protected function generateActivityWithOpenAi(string $prompt, ?array $mediaFile): ?array
    {
        $apiKey = Setting::get('openai_api_key', config('services.openai.key'));
        if (blank($apiKey)) {
            return null;
        }

        $model = Setting::get('openai_model', 'gpt-4o-mini');
        $endpoint = 'https://api.openai.com/v1/chat/completions';

        if (! empty($mediaFile['base64']) && ! empty($mediaFile['mime']) && str_starts_with($mediaFile['mime'], 'image/')) {
            $userContent = [
                ['type' => 'text', 'text' => $prompt],
                [
                    'type' => 'image_url',
                    'image_url' => ['url' => "data:{$mediaFile['mime']};base64,{$mediaFile['base64']}"],
                ],
            ];
        } else {
            $userContent = $prompt;
        }

        $response = Http::timeout(25)->withToken($apiKey)->post($endpoint, [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'You are an expert on UN Sustainable Development Goals. Output only valid JSON.'],
                ['role' => 'user', 'content' => $userContent],
            ],
            'response_format' => ['type' => 'json_object'],
            'temperature' => 0.3,
        ]);

        if (! $response->successful()) {
            throw new Exception('OpenAI API error '.$response->status().': '.$response->body());
        }

        $text = $response->json('choices.0.message.content');

        return $this->parseActivityGenerationResponse($text);
    }

    /**
     * Generate activity using Anthropic Claude API.
     *
     * @param  array{mime?: string, base64?: string}|null  $mediaFile
     */
    protected function generateActivityWithClaude(string $prompt, ?array $mediaFile): ?array
    {
        $apiKey = Setting::get('claude_api_key', config('services.claude.key'));
        if (blank($apiKey)) {
            return null;
        }

        $model = Setting::get('claude_model', 'claude-3-5-haiku-latest');
        $endpoint = 'https://api.anthropic.com/v1/messages';

        $contentBlocks = [];
        if (! empty($mediaFile['base64']) && ! empty($mediaFile['mime'])) {
            if ($mediaFile['mime'] === 'application/pdf') {
                $contentBlocks[] = [
                    'type' => 'document',
                    'source' => [
                        'type' => 'base64',
                        'media_type' => 'application/pdf',
                        'data' => $mediaFile['base64'],
                    ],
                ];
            } elseif (str_starts_with($mediaFile['mime'], 'image/')) {
                $contentBlocks[] = [
                    'type' => 'image',
                    'source' => [
                        'type' => 'base64',
                        'media_type' => $mediaFile['mime'],
                        'data' => $mediaFile['base64'],
                    ],
                ];
            }
        }
        $contentBlocks[] = [
            'type' => 'text',
            'text' => $prompt."\nRespond ONLY with a JSON object.",
        ];

        $response = Http::timeout(25)->withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])->post($endpoint, [
            'model' => $model,
            'max_tokens' => 1500,
            'messages' => [
                ['role' => 'user', 'content' => $contentBlocks],
            ],
        ]);

        if (! $response->successful()) {
            throw new Exception('Claude API error '.$response->status().': '.$response->body());
        }

        $text = $response->json('content.0.text');

        return $this->parseActivityGenerationResponse($text);
    }

    /**
     * Generate activity using Local LLM API.
     */
    protected function generateActivityWithLocalLlm(string $prompt): ?array
    {
        $baseUrl = rtrim(Setting::get('local_llm_url', 'http://localhost:11434/v1'), '/');
        $model = Setting::get('local_llm_model', 'llama3');
        $apiKey = Setting::get('local_llm_api_key', 'ollama');

        $endpoint = "{$baseUrl}/chat/completions";

        $req = Http::timeout(25);
        if ($apiKey) {
            $req = $req->withToken($apiKey);
        }

        $response = $req->post($endpoint, [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'You are an expert on university sustainability events. Output strictly valid JSON.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.3,
        ]);

        if (! $response->successful()) {
            throw new Exception('Local LLM error '.$response->status().': '.$response->body());
        }

        $text = $response->json('choices.0.message.content');

        return $this->parseActivityGenerationResponse($text);
    }

    /**
     * Intelligent heuristic fallback when AI providers are unavailable.
     *
     * @return array{title: string, description: string, sdg_ids: list<int>, activity_types: list<string>, reasons: array<int, string>}
     */
    protected function heuristicGenerateActivity(
        ?string $extractedText,
        ?string $sourceUrl = null,
        ?string $hintTitle = null
    ): array {
        // Derive Title
        $title = $hintTitle;
        if (blank($title) && ! empty($extractedText)) {
            $firstLine = trim(strtok($extractedText, "\n") ?: '');
            if (strlen($firstLine) >= 10 && strlen($firstLine) <= 120) {
                $title = $firstLine;
            } else {
                $title = Str::limit($firstLine, 80);
            }
        }
        if (blank($title) && ! empty($sourceUrl)) {
            $parsed = parse_url($sourceUrl, PHP_URL_PATH) ?: '';
            $segment = basename($parsed);
            $title = ! empty($segment) ? Str::headline(str_replace(['-', '_'], ' ', $segment)) : 'University Sustainable Development Activity';
        }
        if (blank($title)) {
            $title = 'University Sustainable Development Activity';
        }

        // Derive Description
        $description = '';
        if (! empty($extractedText)) {
            $description = Str::limit(trim($extractedText), 600);
        }
        if (blank($description)) {
            $description = 'This activity addresses key sustainable development priorities at Jahangirnagar University, promoting community resilience, academic excellence, and SDG alignment across departmental initiatives.';
        }

        // Derive SDGs
        $heuristic = SdgGoals::suggestByKeywords($title.' '.$description);
        $sdgIds = array_values(array_map('intval', array_keys($heuristic)));
        if (empty($sdgIds)) {
            $sdgIds = [4, 17];
            $heuristic = [
                4 => 'Higher education and academic development',
                17 => 'Partnership for university and institutional goals',
            ];
        }

        // Derive Activity Types
        $lower = strtolower($title.' '.$description);
        $detectedTypes = [];
        if (str_contains($lower, 'workshop')) {
            $detectedTypes[] = 'workshops';
        }
        if (str_contains($lower, 'seminar')) {
            $detectedTypes[] = 'seminars';
        }
        if (str_contains($lower, 'conference')) {
            $detectedTypes[] = 'conferences';
        }
        if (str_contains($lower, 'fair')) {
            $detectedTypes[] = 'fairs';
        }
        if (str_contains($lower, 'symposium')) {
            $detectedTypes[] = 'symposiums';
        }
        if (str_contains($lower, 'research') || str_contains($lower, 'study')) {
            $detectedTypes[] = 'research activities';
        }
        if (str_contains($lower, 'community') || str_contains($lower, 'service') || str_contains($lower, 'outreach')) {
            $detectedTypes[] = 'community engagement';
        }
        if (str_contains($lower, 'train') || str_contains($lower, 'course')) {
            $detectedTypes[] = 'training programs';
        }

        if (empty($detectedTypes)) {
            $detectedTypes = ['seminars'];
        }

        // Derive Intro
        $intro = Str::limit($description, 180, '...');

        // Derive Tags
        $detectedTags = [];
        if (str_contains($lower, 'bio') || str_contains($lower, 'tree') || str_contains($lower, 'environment') || str_contains($lower, 'nature')) {
            $detectedTags[] = 'Biodiversity';
        }
        if (str_contains($lower, 'campus') || str_contains($lower, 'student') || str_contains($lower, 'faculty')) {
            $detectedTags[] = 'Campus life';
        }
        if (str_contains($lower, 'community') || str_contains($lower, 'public') || str_contains($lower, 'society')) {
            $detectedTags[] = 'Community';
        }
        if (str_contains($lower, 'educat') || str_contains($lower, 'learn') || str_contains($lower, 'academic') || str_contains($lower, 'curriculum')) {
            $detectedTags[] = 'Education';
        }
        if (str_contains($lower, 'partner') || str_contains($lower, 'collaborat') || str_contains($lower, 'mou') || str_contains($lower, 'network')) {
            $detectedTags[] = 'Partnerships';
        }
        if (str_contains($lower, 'research') || str_contains($lower, 'study') || str_contains($lower, 'scientific') || str_contains($lower, 'paper')) {
            $detectedTags[] = 'Research';
        }
        if (empty($detectedTags)) {
            $detectedTags = ['Education', 'Community'];
        }

        return [
            'title' => $title,
            'intro' => $intro,
            'description' => $description,
            'tags' => array_values(array_unique($detectedTags)),
            'activity_types' => $detectedTypes,
            'sdg_ids' => $sdgIds,
            'reasons' => $heuristic,
        ];
    }
}
