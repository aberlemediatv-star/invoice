<?php

namespace App\Services\Translation;

use App\Services\Translation\Contracts\BatchTranslator;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiStringTranslator implements BatchTranslator
{
    /**
     * @param  array<string, string>  $sourceKeyToEnglish
     * @return array<string, string>
     */
    public function translateBatch(array $sourceKeyToEnglish, string $targetLanguageLabel, string $targetLocaleCode = ''): array
    {
        $key = (string) config('services.openai.api_key', '');
        if ($key === '') {
            throw new RuntimeException('OPENAI_API_KEY is not configured.');
        }

        $base = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');
        $model = (string) config('services.openai.translation_model', 'gpt-4o-mini');

        $payload = [
            'model' => $model,
            'temperature' => 0.2,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You translate web application UI strings. Reply with a single JSON object whose keys are exactly the input keys and values are translations. Preserve Laravel placeholders like :count, :name, :id, :link, :msg, :body, :status, :platform, :period, :date, :company, :from, :to, :pages, :command unchanged. Do not add or remove keys. Use UTF-8.',
                ],
                [
                    'role' => 'user',
                    'content' => 'Target language: '.$targetLanguageLabel.($targetLocaleCode !== '' ? ' (locale: '.$targetLocaleCode.')' : '')."\n\nInput JSON (English values):\n".json_encode($sourceKeyToEnglish, JSON_UNESCAPED_UNICODE),
                ],
            ],
        ];

        $response = Http::withToken($key)
            ->timeout(120)
            ->post($base.'/chat/completions', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI HTTP '.$response->status().': '.$response->body());
        }

        $content = data_get($response->json(), 'choices.0.message.content');
        if (! is_string($content) || $content === '') {
            throw new RuntimeException('OpenAI returned an empty response.');
        }

        $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($decoded)) {
            throw new RuntimeException('OpenAI returned non-JSON.');
        }

        /** @var array<string, string> $out */
        $out = [];
        foreach ($decoded as $k => $v) {
            if (is_string($k) && is_string($v)) {
                $out[$k] = $v;
            }
        }

        return $out;
    }

    public static function isConfigured(): bool
    {
        return (string) config('services.openai.api_key', '') !== '';
    }

    public static function label(): string
    {
        return 'OpenAI';
    }

    public static function id(): string
    {
        return 'openai';
    }
}
