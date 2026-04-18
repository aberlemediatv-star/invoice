<?php

namespace App\Services\Translation\Providers;

use App\Services\Translation\Contracts\BatchTranslator;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * DeepL API v2 (free or pro key).
 * Free tier: 500 000 chars/month. Pro tier: pay-as-you-go.
 */
class DeepLTranslator implements BatchTranslator
{
    use RestoresPlaceholders;

    public function translateBatch(array $sourceKeyToEnglish, string $targetLanguageLabel, string $targetLocaleCode): array
    {
        $key = (string) config('services.deepl.api_key', '');
        if ($key === '') {
            throw new RuntimeException('DEEPL_API_KEY is not configured.');
        }

        $base = str_contains($key, ':fx')
            ? 'https://api-free.deepl.com/v2'
            : 'https://api.deepl.com/v2';

        $targetLang = $this->normalizeTarget($targetLocaleCode);
        $keys = array_keys($sourceKeyToEnglish);
        $texts = array_map(fn (string $t) => $this->wrapPlaceholders($t), array_values($sourceKeyToEnglish));

        $response = Http::withHeaders(['Authorization' => 'DeepL-Auth-Key '.$key])
            ->timeout(120)
            ->post($base.'/translate', [
                'text' => $texts,
                'source_lang' => 'EN',
                'target_lang' => $targetLang,
                'tag_handling' => 'xml',
                'ignore_tags' => ['x'],
                'preserve_formatting' => true,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('DeepL HTTP '.$response->status().': '.$response->body());
        }

        $translations = data_get($response->json(), 'translations', []);
        $out = [];

        foreach ($translations as $i => $entry) {
            $translated = data_get($entry, 'text', '');
            if (is_string($translated) && $translated !== '' && isset($keys[$i])) {
                $unwrapped = $this->unwrapPlaceholders($translated);
                $out[$keys[$i]] = $this->restorePlaceholders($sourceKeyToEnglish[$keys[$i]], $unwrapped);
            }
        }

        return $out;
    }

    public static function isConfigured(): bool
    {
        return (string) config('services.deepl.api_key', '') !== '';
    }

    public static function label(): string
    {
        return 'DeepL';
    }

    public static function id(): string
    {
        return 'deepl';
    }

    private function wrapPlaceholders(string $text): string
    {
        return preg_replace('/(:[a-zA-Z_]+)/', '<x>$1</x>', $text) ?? $text;
    }

    private function unwrapPlaceholders(string $text): string
    {
        return preg_replace('/<x>(:[a-zA-Z_]+)<\/x>/', '$1', $text) ?? $text;
    }

    private function normalizeTarget(string $code): string
    {
        return match ($code) {
            'en' => 'EN-US',
            'pt' => 'PT-PT',
            'zh' => 'ZH-HANS',
            'zh_TW' => 'ZH-HANT',
            default => strtoupper(str_replace('_', '-', $code)),
        };
    }

}
