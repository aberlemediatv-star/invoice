<?php

namespace App\Services\Translation\Providers;

use App\Services\Translation\Contracts\BatchTranslator;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Free translation via Lingva Translate — an open-source Google Translate proxy.
 * No API key required. Default public instance: lingva.ml.
 * Set LINGVA_URL in .env to use your own instance for higher reliability.
 */
class LingvaTranslator implements BatchTranslator
{
    use RestoresPlaceholders;
    public function translateBatch(array $sourceKeyToEnglish, string $targetLanguageLabel, string $targetLocaleCode): array
    {
        $baseUrl = rtrim((string) config('services.lingva.url', 'https://lingva.ml'), '/');
        $target = $this->normalizeCode($targetLocaleCode);
        $out = [];

        foreach ($sourceKeyToEnglish as $key => $english) {
            $encoded = rawurlencode($english);
            $pathUrl = "{$baseUrl}/api/v1/en/{$target}/{$encoded}";

            if (strlen($pathUrl) > 1800) {
                $response = Http::timeout(30)
                    ->withHeaders(['Accept' => 'application/json'])
                    ->post("{$baseUrl}/api/v1/en/{$target}", ['q' => $english]);
            } else {
                $response = Http::timeout(30)
                    ->withHeaders(['Accept' => 'application/json'])
                    ->get($pathUrl);
            }

            if ($response->status() === 429) {
                if ($out === []) {
                    throw new QuotaExhaustedException(
                        'Lingva rate limit reached. Try again later or switch to another provider.'
                    );
                }

                return $out;
            }

            if (! $response->successful()) {
                if ($out !== []) {
                    return $out;
                }
                throw new RuntimeException('Lingva HTTP '.$response->status().': '.$response->body());
            }

            $translated = data_get($response->json(), 'translation');
            if (is_string($translated) && $translated !== '' && ! str_starts_with($translated, 'Error:')) {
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
        return 'Lingva (free, no key)';
    }

    public static function id(): string
    {
        return 'lingva';
    }

    private function normalizeCode(string $code): string
    {
        return match ($code) {
            'zh' => 'zh',
            'zh_TW' => 'zh_HANT',
            'pt_BR' => 'pt',
            default => explode('_', $code)[0],
        };
    }

}
