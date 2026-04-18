<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class FillTranslationStringsCommand extends Command
{
    protected $signature = 'translations:fill-mymemory
                            {--locale=* : Locale code(s) to fill; omit for all except en}
                            {--force : Replace every value even if it already differs from English}
                            {--sleep=120 : Milliseconds to wait between HTTP calls}
                            {--max-keys=0 : If >0, stop after this many translated strings per locale (testing)}
                            {--reference=en : Source locale JSON filename (without .json)}';

    protected $description = 'Fill JSON translation strings using the free MyMemory API (machine translation). Skips keys where the value already differs from English unless --force.';

    public function handle(): int
    {
        $ref = (string) $this->option('reference');
        $refPath = lang_path($ref.'.json');
        if (! is_file($refPath)) {
            $this->error("Reference file missing: {$refPath}");

            return self::FAILURE;
        }

        $english = json_decode(File::get($refPath), true, 512, JSON_THROW_ON_ERROR);
        $sleepUs = max(0, (int) $this->option('sleep')) * 1000;

        $locales = $this->option('locale');
        if ($locales === []) {
            $locales = collect(File::glob(lang_path('*.json')))
                ->map(fn (string $p): string => basename($p, '.json'))
                ->reject(fn (string $c): bool => $c === $ref)
                ->values()
                ->all();
        }

        $force = (bool) $this->option('force');

        foreach ($locales as $locale) {
            if ($locale === $ref) {
                continue;
            }
            $path = lang_path($locale.'.json');
            if (! is_file($path)) {
                $this->warn("Skipping missing file: {$path}");

                continue;
            }

            $target = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
            $pair = $this->langPair($locale);
            $updated = 0;
            $skipped = 0;
            $maxKeys = max(0, (int) $this->option('max-keys'));

            foreach ($english as $key => $sourceText) {
                if (! is_string($sourceText) || $sourceText === '') {
                    continue;
                }
                $current = $target[$key] ?? '';
                if (! $force && is_string($current) && $current !== '' && $current !== $sourceText) {
                    $skipped++;

                    continue;
                }

                $translated = $this->translateLine($sourceText, $pair, $sleepUs);
                if ($translated === null) {
                    $this->error("Stopped on quota or error while translating [{$locale}] {$key}");

                    return self::FAILURE;
                }
                $target[$key] = $translated;
                $updated++;
                if ($maxKeys > 0 && $updated >= $maxKeys) {
                    break;
                }
            }

            ksort($target);
            File::put(
                $path,
                json_encode($target, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n"
            );

            $this->info("{$locale}: updated {$updated}, skipped (already translated) {$skipped}, pair {$pair}");
        }

        $this->info('Done. Run php artisan translations:verify-json --reference='.$ref);

        return self::SUCCESS;
    }

    private function langPair(string $locale): string
    {
        $target = match ($locale) {
            'fil' => 'tl',
            'zh' => 'zh-CN',
            'zh_TW' => 'zh-TW',
            default => $locale,
        };

        return 'en|'.$target;
    }

    private function translateLine(string $text, string $langpair, int $sleepUs): ?string
    {
        $chunkSize = 450;
        if (mb_strlen($text) <= $chunkSize) {
            return $this->translateChunk($text, $langpair, $sleepUs);
        }

        $parts = [];
        $len = mb_strlen($text);
        for ($offset = 0; $offset < $len; $offset += $chunkSize) {
            $chunk = mb_substr($text, $offset, $chunkSize);
            $t = $this->translateChunk($chunk, $langpair, $sleepUs);
            if ($t === null) {
                return null;
            }
            $parts[] = $t;
        }

        return implode('', $parts);
    }

    private function translateChunk(string $text, string $langpair, int $sleepUs): ?string
    {
        if ($sleepUs > 0) {
            usleep($sleepUs);
        }

        $url = 'https://api.mymemory.translated.net/get?q='.rawurlencode($text).'&langpair='.rawurlencode($langpair);
        $response = Http::timeout(25)->get($url);
        if (! $response->successful()) {
            return null;
        }

        $json = $response->json();
        if (($json['responseStatus'] ?? 0) !== 200) {
            return null;
        }
        if (! empty($json['quotaFinished'])) {
            return null;
        }

        $out = $json['responseData']['translatedText'] ?? null;
        if (! is_string($out) || $out === '') {
            return null;
        }

        return html_entity_decode($out, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
