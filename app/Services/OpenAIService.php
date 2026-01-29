<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Interfaces\OpenAIServiceInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class OpenAIService implements OpenAIServiceInterface
{
    public function responses(string $prompt, ?string $model = null, int $maxTokens = 1200): array
    {
        $apiKey = (string) config('services.openai.key', '');
        $base   = rtrim((string) config('services.openai.base', 'https://api.openai.com'), '/');
        $model  = $model ?: (string) config('services.openai.model', 'gpt-4o-mini');

        if ($apiKey === '') {
            return ['ok' => false, 'error' => 'OPENAI_API_KEY is missing'];
        }

        $runner = function () use ($base, $apiKey, $prompt, $model, $maxTokens) {
            $payload = [
                'model'             => $model,
                'input'             => $prompt,
                'max_output_tokens' => $maxTokens,
            ];

            $res = Http::withToken($apiKey)
                ->timeout(60)
                ->acceptJson()
                ->post($base . '/v1/responses', $payload);

            if (!$res->ok()) {
                $data = $res->json();
                $msg  = $data['error']['message'] ?? ('HTTP ' . $res->status());
                return ['ok' => false, 'error' => $msg, 'raw' => $data];
            }

            $data = $res->json();
            $text = '';

            if (isset($data['output'][0]['content'])) {
                foreach ($data['output'][0]['content'] as $part) {
                    if (($part['type'] ?? '') === 'output_text' && isset($part['text'])) {
                        $text .= (string) $part['text'];
                    }
                }
            }
            if ($text === '' && isset($data['content'][0]['text'])) {
                $text = (string) $data['content'][0]['text'];
            }

            return ['ok' => true, 'text' => trim($text), 'raw' => $data];
        };

        // TTL cache dari services.openai.cache_ttl atau env AI_OPENAI_CACHE_TTL
        $ttl = (int) (config('services.openai.cache_ttl') ?? env('AI_OPENAI_CACHE_TTL', 0));
        if ($ttl > 0) {
            $key = 'ai:openai:' . md5(json_encode([$model, $maxTokens, $prompt], JSON_UNESCAPED_UNICODE));
            return Cache::remember($key, $ttl, $runner);
        }

        return $runner();
    }
}
