<?php

namespace App\Services\Translation\Providers;

use App\Services\Translation\Contracts\BatchTranslator;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Free machine translation via MyMemory (mymemory.translated.net).
 * No API key required. Anonymous: 5 000 chars/day; with email: 50 000 chars/day.
 * Translates one string at a time, so batches are looped sequentially.
 */
class MyMemoryTranslator implements BatchTranslator
{
    use RestoresPlaceholders;

    public function translateBatch(array $sourceKeyToEnglish, string $targetLanguageLabel, string $targetLocaleCode): array
    {
        $langPair = 'en|'.$this->normalizeCode($targetLocaleCode);
        $email = (string) config('services.mymemory.email', '');
        $out = [];

        foreach ($sourceKeyToEnglish as $key => $english) {
            $query = [
                'q' => $english,
                'langpair' => $langPair,
            ];
            if ($email !== '') {
                $query['de'] = $email;
            }

            $response = Http::timeout(30)
                ->get('https://api.mymemory.translated.net/get', $query);

            if ($response->status() === 429 || ($response->successful() && $this->isQuotaWarning($response))) {
                if ($out === []) {
                    throw new QuotaExhaustedException(
                        'MyMemory daily limit reached. Add MYMEMORY_EMAIL to .env (raises limit to 50 000 chars/day) or switch to DeepL / OpenAI.'
                    );
                }

                return $out;
            }

            if (! $response->successful()) {
                throw new RuntimeException('MyMemory HTTP '.$response->status().': '.$response->body());
            }

            $translated = data_get($response->json(), 'responseData.translatedText');
            if (is_string($translated) && $translated !== '') {
                $out[$key] = $this->restorePlaceholders($english, $translated);
            }
        }

        return $out;
    }

    public static function isConfigured(): bool
    {
        return true;
    }

    public static function label(): string
    {
        return 'MyMemory (free, no key)';
    }

    public static function id(): string
    {
        return 'mymemory';
    }

    private function isQuotaWarning(\Illuminate\Http\Client\Response $response): bool
    {
        $text = (string) data_get($response->json(), 'responseData.translatedText', '');

        return stripos($text, 'MYMEMORY WARNING: YOU USED ALL AVAILABLE FREE TRANSLATIONS') !== false;
    }

    private function normalizeCode(string $code): string
    {
        return match ($code) {
            'zh' => 'zh-CN',
            'zh_TW' => 'zh-TW',
            default => str_replace('_', '-', $code),
        };
    }

}
