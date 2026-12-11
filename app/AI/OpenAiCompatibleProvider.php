<?php

namespace App\AI;

use App\Models\AiRun;
use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * OpenAI-compatible chat completions provider (Prompt 13).
 * Settings: ai_provider=openai_compatible, ai_base_url, ai_api_key (stored encrypted), ai_model, ai_monthly_cap.
 * The API key is never logged.
 */
class OpenAiCompatibleProvider implements AiProvider
{
    public function providerName(): string
    {
        return 'openai_compatible';
    }

    public function run(AiTask $task): AiResult
    {
        $baseUrl = rtrim((string) Setting::get('ai_base_url', ''), '/');
        $model = (string) Setting::get('ai_model', '');
        $apiKey = $this->resolveApiKey();

        if ($baseUrl === '' || $model === '' || $apiKey === '') {
            throw new RuntimeException('OpenAI-compatible provider is not configured (base_url, api_key and model are required in Settings).');
        }

        $cap = (int) (Setting::get('ai_monthly_cap', 0) ?: 0);
        if ($cap > 0) {
            $callsThisMonth = AiRun::query()
                ->where('provider', 'openai_compatible')
                ->where('status', 'done')
                ->where('created_at', '>=', now()->startOfMonth())
                ->count();
            if ($callsThisMonth >= $cap) {
                throw new RuntimeException("Monthly AI call cap ({$cap}) reached; falling back to manual mode.");
            }
        }

        $messages = [
            ['role' => 'system', 'content' => $task->system],
            ['role' => 'user', 'content' => $task->user."\n\nReturn ONLY valid JSON. No markdown fences, no commentary."],
        ];
        if ($task->jsonSchemaHint) {
            $messages[] = ['role' => 'user', 'content' => 'JSON shape: '.$task->jsonSchemaHint];
        }

        $lastError = null;
        for ($attempt = 1; $attempt <= 3; $attempt++) { // initial try + 2 retries
            try {
                $response = Http::timeout(60)
                    ->acceptJson()
                    ->withToken($apiKey)
                    ->post($baseUrl.'/chat/completions', [
                        'model' => $model,
                        'temperature' => 0.2,
                        'messages' => $messages,
                    ]);

                if (! $response->successful()) {
                    throw new RuntimeException('AI provider HTTP '.$response->status().': '.mb_substr($response->body(), 0, 300));
                }

                $content = (string) ($response->json('choices.0.message.content') ?? '');
                if (trim($content) === '') {
                    throw new RuntimeException('AI provider returned an empty response.');
                }

                $data = self::decodeJsonPayload($content);
                if ($data === null) {
                    throw new RuntimeException('AI provider response was not valid JSON.');
                }

                $run = AiRun::create([
                    'task' => $task->name,
                    'provider' => 'openai_compatible',
                    'model' => $model,
                    'prompt' => $task->fullPrompt(),
                    'system_prompt' => $task->system,
                    'user_prompt' => $task->user,
                    'response' => $content,
                    'status' => 'done',
                    'context' => $task->context,
                    'error' => null,
                ]);

                return AiResult::done($data, $run);
            } catch (\Throwable $e) {
                $lastError = $e;
                // Deliberately do not log the request (it contains the API key header).
            }
        }

        AiRun::create([
            'task' => $task->name,
            'provider' => 'openai_compatible',
            'model' => $model,
            'prompt' => $task->fullPrompt(),
            'system_prompt' => $task->system,
            'user_prompt' => $task->user,
            'response' => null,
            'status' => 'error',
            'context' => $task->context,
            'error' => mb_substr($lastError?->getMessage() ?? 'Unknown provider error', 0, 1000),
        ]);

        throw new RuntimeException('OpenAI-compatible provider failed after retries: '.($lastError?->getMessage() ?? 'unknown error'));
    }

    private function resolveApiKey(): string
    {
        $stored = (string) (Setting::get('ai_api_key', '') ?? '');
        if ($stored === '') {
            return '';
        }
        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            return $stored; // plain value (e.g. seeded in tests / env-style settings)
        }
    }

    /** Strips markdown code fences and decodes a JSON object/array payload. */
    public static function decodeJsonPayload(string $raw): ?array
    {
        $text = trim($raw);
        $text = preg_replace('/^```(?:json)?\s*/i', '', $text) ?? $text;
        $text = preg_replace('/\s*```$/', '', $text) ?? $text;
        $decoded = json_decode(trim($text), true);

        return is_array($decoded) ? $decoded : null;
    }
}
