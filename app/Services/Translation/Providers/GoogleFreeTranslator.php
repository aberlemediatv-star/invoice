<?php

namespace App\Services\Translation\Providers;

use App\Services\Translation\Contracts\BatchTranslator;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Free translation via the unofficial Google Translate endpoint used by
 * the Chrome dictionary extension. No API key required.
 * May be rate-limited or blocked by Google without notice.
 */
class GoogleFreeTranslator implements BatchTranslator
{
    use RestoresPlaceholders;

    private const ENDPOINT = 'https://clients5.google.com/translate_a/t';

    public function translateBatch(array $sourceKeyToEnglish, string $targetLanguageLabel, string $targetLocaleCode): array
    {
        $target = $this->normalizeCode($targetLocaleCode);
        $out = [];

        foreach ($sourceKeyToEnglish as $key => $english) {
            $response = Http::timeout(30)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                ])
                ->get(self::ENDPOINT, [
                    'client' => 'dict-chrome-ex',
                    'sl' => 'en',
                    'tl' => $target,
                    'q' => $english,
                ]);

            if ($response->status() === 429 || $response->status() === 403) {
                if ($out === []) {
                    throw new QuotaExhaustedException(
                        'Google Translate (free) rate limit reached. Switch to another provider or try again later.'
                    );
                }

                return $out;
            }

            if (! $response->successful()) {
                if ($out !== []) {
                    return $out;
                }
                throw new RuntimeException('Google Free HTTP '.$response->status().': '.$response->body());
            }

            $translated = $this->extractTranslation($response->json());
            if ($translated !== null) {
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
        return 'Google Free (no key)';
    }

    public static function id(): string
    {
        return 'google-free';
    }

    /**
     * The response format varies — handle both array-of-arrays and sentences-object forms.
     */
    private function extractTranslation(mixed $json): ?string
    {
        if (! is_array($json)) {
            return null;
        }

        // Format 1: [["translated","original",...], ...]
        if (isset($json[0]) && is_array($json[0]) && isset($json[0][0]) && is_string($json[0][0])) {
            $parts = [];
            foreach ($json as $segment) {
                if (is_array($segment) && isset($segment[0]) && is_string($segment[0])) {
                    $parts[] = $segment[0];
                }
            }

            return $parts !== [] ? implode('', $parts) : null;
        }

        // Format 2: {"sentences":[{"trans":"...","orig":"..."},...]}
        $sentences = data_get($json, 'sentences');
        if (is_array($sentences)) {
            $parts = [];
            foreach ($sentences as $s) {
                $t = data_get($s, 'trans');
                if (is_string($t)) {
                    $parts[] = $t;
                }
            }

            return $parts !== [] ? implode('', $parts) : null;
        }

        // Format 3: simple string in first element
        if (isset($json[0]) && is_string($json[0])) {
            return $json[0];
        }

        return null;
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
