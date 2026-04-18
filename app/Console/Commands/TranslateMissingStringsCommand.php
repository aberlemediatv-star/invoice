<?php

namespace App\Console\Commands;

use App\Services\Invoices\CountryInvoiceConfig;
use App\Services\Translation\Providers\QuotaExhaustedException;
use App\Services\Translation\TranslationFileLocator;
use App\Services\Translation\TranslationProviderResolver;
use Illuminate\Console\Command;
use Throwable;

class TranslateMissingStringsCommand extends Command
{
    protected $signature = 'invoice:translate-missing
                            {--module=core : Translation module slug (core = lang/{locale}.json)}
                            {--locale=* : Target locale code(s); omit = all supported except en}
                            {--provider= : Provider id: openai (GPT, recommended for bulk), deepl, google-free, lingva, mymemory}
                            {--strategy=missing : missing = absent/empty only | untranslated = missing OR value still English | all = retranslate every key from en}
                            {--parity : First merge all keys from English (en) into each locale so files match en key set; new keys get English text until translated}
                            {--sync-keys-only : Only merge keys from English into locale files (no API); use before GPT bulk}
                            {--batch-size=80 : Max keys per API batch (OpenAI/DeepL: 80 is efficient)}
                            {--max-batches=500 : Safety cap per locale}
                            {--dry-run : Print counts only (missing / same-as-English / orphan keys)}';

    protected $description = 'Bulk-translate locale JSON from English: optional key parity with en, then missing / untranslated / full retranslation. Best quality: --provider=openai (GPT).';

    public function handle(): int
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        if (function_exists('ini_set')) {
            @ini_set('max_execution_time', '0');
        }

        $module = (string) $this->option('module');
        $batchSize = max(1, min(120, (int) $this->option('batch-size')));
        $maxBatches = max(1, (int) $this->option('max-batches'));
        $dryRun = (bool) $this->option('dry-run');
        $providerOpt = (string) $this->option('provider');
        $parity = (bool) $this->option('parity');
        $strategy = strtolower(trim((string) $this->option('strategy')));

        if (! in_array($strategy, ['missing', 'untranslated', 'all'], true)) {
            $this->error('Invalid --strategy. Use: missing, untranslated, or all.');

            return self::FAILURE;
        }

        if ($parity && $strategy === 'missing') {
            $this->warn('With --parity, new keys are filled with English text; switching strategy to untranslated.');
            $strategy = 'untranslated';
        }

        $loc = app(TranslationFileLocator::class);
        if (! in_array($module, $loc->allowedSlugs(), true)) {
            $this->error("Unknown module [{$module}]. Allowed: ".implode(', ', $loc->allowedSlugs()));

            return self::FAILURE;
        }

        $supported = config('app.supported_locales', ['en']);
        $localeArgs = $this->option('locale');
        /** @var list<string> $locales */
        $locales = $localeArgs !== [] && $localeArgs !== null
            ? array_values(array_filter((array) $localeArgs, fn ($c) => $c !== '' && $c !== 'en' && in_array((string) $c, $supported, true)))
            : array_values(array_filter($supported, fn ($c) => $c !== 'en'));

        if ($locales === []) {
            $this->error('No target locales (use --locale=de or omit for all non-English supported locales).');

            return self::FAILURE;
        }

        $source = $loc->load($module, 'en');
        if ($source === []) {
            $this->error('English (en) source is empty for this module.');

            return self::FAILURE;
        }

        if ($dryRun) {
            $this->info('Dry run — per locale (vs en): missing keys, same-as-English (untranslated), orphan keys in locale file');
            foreach ($locales as $code) {
                $target = $loc->load($module, $code);
                $missing = $this->countMissing($source, $target);
                $untranslated = $this->countUntranslated($source, $target);
                $orphans = $this->countOrphans($source, $target);
                $this->line(sprintf('  %s: missing=%d untranslated=%d orphans=%d', $code, $missing, $untranslated, $orphans));
            }

            return self::SUCCESS;
        }

        if ((bool) $this->option('sync-keys-only')) {
            foreach ($locales as $targetLocale) {
                $target = $loc->load($module, $targetLocale);
                $loc->save($module, $targetLocale, array_merge($source, $target));
                $this->line("  {$targetLocale}: merged keys from English");
            }
            $this->info('Done — every locale file now contains all keys from en (existing translations kept).');

            return self::SUCCESS;
        }

        try {
            $ai = TranslationProviderResolver::resolveOrFail($providerOpt !== '' ? $providerOpt : null);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Provider: '.$ai::label().' ('.$ai::id().') — strategy: '.$strategy.($parity ? ' + parity' : ''));
        if ($ai::id() === 'openai') {
            $this->comment('OpenAI GPT: large batches (--batch-size=80) keep cost and time low for full locale sweeps.');
        }
        $this->newLine();

        foreach ($locales as $targetLocale) {
            $label = CountryInvoiceConfig::languages()[$targetLocale] ?? $targetLocale;
            $this->info("Locale {$targetLocale} ({$label})");

            if ($parity) {
                $target = $loc->load($module, $targetLocale);
                $mergedParity = array_merge($source, $target);
                $loc->save($module, $targetLocale, $mergedParity);
                $this->line('  parity: merged all keys from English (existing translations kept).');
            }

            $batches = 0;
            $total = 0;
            /** @var array<string, true> $doneKeys */
            $doneKeys = [];

            while ($batches < $maxBatches) {
                $target = $loc->load($module, $targetLocale);
                $merged = array_merge($source, $target);
                $batch = $this->pickBatch($source, $target, $batchSize, $strategy, $strategy === 'all' ? $doneKeys : null);
                if ($batch === []) {
                    break;
                }

                if ($strategy === 'all') {
                    foreach (array_keys($batch) as $k) {
                        $doneKeys[$k] = true;
                    }
                }

                try {
                    $translated = $ai->translateBatch($batch, $label, $targetLocale);
                } catch (QuotaExhaustedException $e) {
                    $this->warn('  '.$e->getMessage());
                    $this->warn('  Continue with another provider, e.g. --provider=openai or --provider=lingva');

                    break;
                }

                foreach ($translated as $k => $v) {
                    if (array_key_exists($k, $source)) {
                        $merged[$k] = $v;
                    }
                }
                $loc->save($module, $targetLocale, $merged);

                $n = count($translated);
                $total += $n;
                $batches++;
                $this->line("  batch {$batches}: {$n} strings");

                if ($n === 0) {
                    $this->warn('  Provider returned no strings; stopping this locale to avoid a loop.');

                    break;
                }

                if (in_array($strategy, ['missing', 'untranslated'], true) && $batch !== []) {
                    $allStillEnglish = true;
                    foreach (array_keys($batch) as $k) {
                        if (! array_key_exists($k, $merged) || ($merged[$k] ?? '') !== ($source[$k] ?? '')) {
                            $allStillEnglish = false;

                            break;
                        }
                    }
                    if ($allStillEnglish) {
                        $this->warn('  No change after MT (e.g. product names kept identical); stopping this locale.');

                        break;
                    }
                }
            }

            $this->info("  done: {$total} strings in {$batches} batch(es)");
            $this->newLine();
        }

        $this->info('Finished.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, string>  $source
     * @param  array<string, string>  $target
     */
    private function countMissing(array $source, array $target): int
    {
        $n = 0;
        foreach (array_keys($source) as $k) {
            if (! array_key_exists($k, $target) || ($target[$k] ?? '') === '') {
                $n++;
            }
        }

        return $n;
    }

    /**
     * @param  array<string, string>  $source
     * @param  array<string, string>  $target
     */
    private function countUntranslated(array $source, array $target): int
    {
        $n = 0;
        foreach ($source as $k => $enVal) {
            if (! array_key_exists($k, $target) || ($target[$k] ?? '') === '') {
                $n++;
            } elseif (($target[$k] ?? '') === $enVal) {
                $n++;
            }
        }

        return $n;
    }

    /**
     * Keys present in locale but not in English source.
     *
     * @param  array<string, string>  $source
     * @param  array<string, string>  $target
     */
    private function countOrphans(array $source, array $target): int
    {
        $n = 0;
        foreach (array_keys($target) as $k) {
            if (! array_key_exists($k, $source)) {
                $n++;
            }
        }

        return $n;
    }

    /**
     * @param  array<string, string>  $source
     * @param  array<string, string>  $target
     * @param  array<string, true>|null  $doneKeys  for strategy "all" only (caller mutates between batches)
     * @return array<string, string>
     */
    private function pickBatch(
        array $source,
        array $target,
        int $batchSize,
        string $strategy,
        ?array $doneKeys,
    ): array {
        $keys = array_keys($source);
        sort($keys);
        $batch = [];

        foreach ($keys as $k) {
            if (count($batch) >= $batchSize) {
                break;
            }
            if ($doneKeys !== null && isset($doneKeys[$k])) {
                continue;
            }

            $enVal = $source[$k];
            $include = match ($strategy) {
                'missing' => ! array_key_exists($k, $target) || ($target[$k] ?? '') === '',
                'untranslated' => ! array_key_exists($k, $target) || ($target[$k] ?? '') === '' || ($target[$k] ?? '') === $enVal,
                'all' => true,
                default => false,
            };

            if ($include) {
                $batch[$k] = $enVal;
            }
        }

        return $batch;
    }
}
