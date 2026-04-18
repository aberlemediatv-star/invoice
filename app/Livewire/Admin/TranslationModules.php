<?php

namespace App\Livewire\Admin;

use App\Services\Invoices\CountryInvoiceConfig;
use App\Services\Translation\Contracts\BatchTranslator;
use App\Services\Translation\Providers\QuotaExhaustedException;
use App\Services\Translation\TranslationFileLocator;
use App\Services\Translation\TranslationProviderResolver;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Throwable;

class TranslationModules extends Component
{
    private const int AI_BATCH_SIZE = 22;

    /** Max OpenAI round-trips per single Livewire action (avoids timeouts). */
    private const int AI_MAX_BATCHES_PER_RUN = 20;

    public string $module = TranslationFileLocator::CORE;

    public string $locale = 'en';

    public string $search = '';

    public int $page = 1;

    public int $perPage = 40;

    public int $lastPage = 1;

    /** @var array<string, string> */
    public array $values = [];

    /** overview | manual | ai */
    public string $tab = 'overview';

    /** @var list<string> */
    public array $aiTargetLocales = [];

    /** @var list<string> keys selected on the current page (manual / bulk AI) */
    public array $selectedKeys = [];

    /** @var list<string> locale codes checked in the overview table */
    public array $selectedOverviewLocales = [];

    public string $translationProvider = '';

    public function mount(): void
    {
        $supported = config('app.supported_locales', ['en']);
        if (! in_array($this->locale, $supported, true)) {
            $fallback = app()->getLocale();
            $this->locale = in_array($fallback, $supported, true) ? $fallback : 'en';
        }
        $this->translationProvider = TranslationProviderResolver::defaultId();
        $this->refreshRows();
    }

    public function updatedModule(): void
    {
        $this->page = 1;
        $this->selectedKeys = [];
        $this->refreshRows();
    }

    public function updatedLocale(): void
    {
        $this->page = 1;
        $this->selectedKeys = [];
        $this->refreshRows();
    }

    public function editLanguage(string $code): void
    {
        $this->locale = $code;
        $this->tab = 'manual';
        $this->page = 1;
        $this->selectedKeys = [];
        $this->refreshRows();
    }

    public function clearOverviewSelection(): void
    {
        $this->selectedOverviewLocales = [];
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
        $this->selectedKeys = [];
        $this->refreshRows();
    }

    public function updatedPage(): void
    {
        $this->selectedKeys = [];
        $this->refreshRows();
    }

    public function gotoPage(int $p): void
    {
        $this->page = max(1, min($p, $this->lastPage));
        $this->selectedKeys = [];
        $this->refreshRows();
    }

    public function refreshRows(): void
    {
        $loc = app(TranslationFileLocator::class);
        $all = $loc->load($this->module, $this->locale);
        $keys = array_keys($all);
        if ($this->search !== '') {
            $q = mb_strtolower($this->search);
            $keys = array_values(array_filter($keys, function ($k) use ($all, $q) {
                return str_contains(mb_strtolower($k), $q)
                    || str_contains(mb_strtolower((string) ($all[$k] ?? '')), $q);
            }));
        }
        sort($keys);
        $count = count($keys);
        $this->lastPage = max(1, (int) ceil($count / $this->perPage));
        $this->page = min($this->page, $this->lastPage);
        $slice = array_slice($keys, ($this->page - 1) * $this->perPage, $this->perPage);
        $this->values = [];
        foreach ($slice as $k) {
            $this->values[$k] = $all[$k] ?? '';
        }
    }

    public function toggleSelectAllOnPage(): void
    {
        $pageKeys = array_keys($this->values);
        if ($pageKeys === []) {
            return;
        }
        $allSelected = empty(array_diff($pageKeys, $this->selectedKeys));
        if ($allSelected) {
            $this->selectedKeys = array_values(array_diff($this->selectedKeys, $pageKeys));
        } else {
            $this->selectedKeys = array_values(array_unique([...$this->selectedKeys, ...$pageKeys]));
        }
    }

    public function clearKeySelection(): void
    {
        $this->selectedKeys = [];
    }

    public function save(TranslationFileLocator $loc): void
    {
        $this->authorizeAdmin();
        $all = $loc->load($this->module, $this->locale);
        foreach ($this->values as $k => $v) {
            $all[$k] = $v;
        }
        $loc->save($this->module, $this->locale, $all);
        session()->flash('status', __('Translation strings saved.'));
        $this->refreshRows();
    }

    private function resolveTranslator(): BatchTranslator
    {
        return TranslationProviderResolver::resolve(
            $this->translationProvider !== '' ? $this->translationProvider : null
        );
    }

    /**
     * Same as {@see aiTranslateUntranslated()} — kept for tests and backwards compatibility.
     */
    public function aiFillNext(TranslationFileLocator $loc = null): void
    {
        $this->aiTranslateUntranslated($loc);
    }

    public function aiTranslateUntranslated(TranslationFileLocator $loc = null): void
    {
        $this->runAiAction($loc ?? app(TranslationFileLocator::class), $this->resolveTranslator(), 'untranslated');
    }

    public function aiTranslateMissing(TranslationFileLocator $loc = null): void
    {
        $this->runAiAction($loc ?? app(TranslationFileLocator::class), $this->resolveTranslator(), 'missing');
    }

    public function aiRetranslateAll(TranslationFileLocator $loc = null): void
    {
        $this->runAiAction($loc ?? app(TranslationFileLocator::class), $this->resolveTranslator(), 'full');
    }

    public function aiTranslateSelected(TranslationFileLocator $loc = null): void
    {
        $this->runAiAction($loc ?? app(TranslationFileLocator::class), $this->resolveTranslator(), 'selected');
    }

    private function runAiAction(TranslationFileLocator $loc, BatchTranslator $ai, string $mode): void
    {
        $this->authorizeAdmin();

        if ($mode === 'selected' && $this->selectedKeys === []) {
            $this->addError('selectedKeys', __('Select one or more keys on the current page.'));

            return;
        }

        $locales = $this->normalizedAiLocales();
        if ($locales === []) {
            $this->addError('aiTargetLocales', __('Select at least one target language (not English), or set the Language field to a non-English locale.'));

            return;
        }

        $source = $loc->load($this->module, 'en');
        if ($source === []) {
            $this->addError('source', __('English (en) source is empty for this module.'));

            return;
        }

        $this->extendExecutionTimeForTranslation();

        $batchesLeft = self::AI_MAX_BATCHES_PER_RUN;
        $totalStrings = 0;
        $batchCount = 0;
        $localeLabels = [];

        $trackDoneKeys = in_array($mode, ['full', 'selected'], true);

        try {
            foreach ($locales as $targetLocale) {
                $doneKeys = [];
                while ($batchesLeft > 0) {
                    $target = $loc->load($this->module, $targetLocale);
                    $merged = array_merge($source, $target);
                    $batch = $this->pickNextAiBatch(
                        $mode,
                        $source,
                        $target,
                        $merged,
                        $trackDoneKeys ? $doneKeys : null
                    );
                    if ($batch === []) {
                        break;
                    }

                    if ($trackDoneKeys) {
                        foreach (array_keys($batch) as $k) {
                            $doneKeys[$k] = true;
                        }
                    }

                    $label = CountryInvoiceConfig::languages()[$targetLocale] ?? $targetLocale;
                    $localeLabels[$targetLocale] = $label;

                    $translated = $ai->translateBatch($batch, $label, $targetLocale);
                    foreach ($translated as $k => $v) {
                        if (array_key_exists($k, $source)) {
                            $merged[$k] = $v;
                        }
                    }
                    $loc->save($this->module, $targetLocale, $merged);
                    $totalStrings += count($translated);
                    $batchCount++;
                    $batchesLeft--;

                    $this->extendExecutionTimeForTranslation();
                    $this->streamTranslationProgress(
                        $batchCount,
                        self::AI_MAX_BATCHES_PER_RUN,
                        $targetLocale,
                        $label,
                        $totalStrings,
                        count($translated),
                    );
                }
            }
        } catch (QuotaExhaustedException $e) {
            $quotaHit = true;
            $quotaMessage = $e->getMessage();
        } catch (Throwable $e) {
            $this->addError('ai', $e->getMessage());

            return;
        }

        if ($totalStrings === 0 && ! isset($quotaHit)) {
            session()->flash('status', __('No matching strings to translate for this action.'));

            $this->refreshRows();

            return;
        }

        if ($totalStrings === 0 && isset($quotaHit)) {
            $this->addError('ai', $quotaMessage);

            return;
        }

        $localeList = implode(', ', array_keys($localeLabels));
        $message = __('AI translated :count strings for :locales (:batches batches).', [
            'count' => $totalStrings,
            'locales' => $localeList,
            'batches' => $batchCount,
        ]);
        if (isset($quotaHit)) {
            $message .= ' '.$quotaMessage;
        } elseif ($batchesLeft === 0) {
            $message .= ' '.__('Batch limit reached for this request — run the same action again to continue.');
        }
        session()->flash('status', $message);

        $this->refreshRows();
    }

    /**
     * @return list<string>
     */
    private function normalizedAiLocales(): array
    {
        $supported = config('app.supported_locales', ['en']);
        $picked = [];
        foreach ($this->aiTargetLocales as $code) {
            $code = (string) $code;
            if ($code !== '' && $code !== 'en' && in_array($code, $supported, true)) {
                $picked[$code] = true;
            }
        }

        if ($picked !== []) {
            return array_keys($picked);
        }

        if ($this->locale !== 'en' && in_array($this->locale, $supported, true)) {
            return [$this->locale];
        }

        return [];
    }

    /**
     * @param  array<string, bool>|null  $doneKeys  only for full / selected: avoid re-sending the same keys in one run
     * @return array<string, string>
     */
    private function pickNextAiBatch(
        string $mode,
        array $source,
        array $target,
        array $merged,
        ?array $doneKeys,
    ): array {
        $keys = array_keys($source);
        sort($keys);
        $batch = [];

        foreach ($keys as $k) {
            if (count($batch) >= self::AI_BATCH_SIZE) {
                break;
            }
            if ($doneKeys !== null && isset($doneKeys[$k])) {
                continue;
            }

            $enVal = $source[$k];
            $include = match ($mode) {
                'untranslated' => ($merged[$k] ?? '') === $enVal,
                'missing' => ! array_key_exists($k, $target) || ($target[$k] ?? '') === '',
                'full' => true,
                'selected' => in_array($k, $this->selectedKeys, true),
                default => false,
            };

            if ($include) {
                $batch[$k] = $enVal;
            }
        }

        return $batch;
    }

    /**
     * PHP default max_execution_time (often 30s) is too low for many sequential HTTP translations.
     */
    private function extendExecutionTimeForTranslation(): void
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        if (function_exists('ini_set')) {
            @ini_set('max_execution_time', '0');
        }
    }

    private function streamTranslationProgress(
        int $batchNumber,
        int $maxBatchesInRun,
        string $targetLocale,
        string $localeLabel,
        int $totalStringsSoFar,
        int $lastBatchStringCount,
    ): void {
        $pct = $maxBatchesInRun > 0 ? min(99, (int) round(($batchNumber / $maxBatchesInRun) * 100)) : 0;

        $batchLine = __('Batch :current of up to :max', ['current' => $batchNumber, 'max' => $maxBatchesInRun]);
        $localeLine = __('Locale: :name (:code)', ['name' => $localeLabel, 'code' => $targetLocale]);
        $countLine = __('Strings translated this run: :n', ['n' => $totalStringsSoFar]);
        $lastLine = __('Last batch: :n strings', ['n' => $lastBatchStringCount]);

        if (app()->runningUnitTests()) {
            return;
        }

        $html = '<div class="rounded-xl border border-brand-200 bg-brand-50/90 px-4 py-3 text-sm text-slate-800 shadow-sm">'
            .'<p class="font-semibold text-brand-900">'.e(__('Translation in progress')).'</p>'
            .'<p class="mt-1 text-xs text-slate-600">'.e($batchLine).'</p>'
            .'<p class="text-xs text-slate-600">'.e($localeLine).'</p>'
            .'<p class="text-xs text-slate-600">'.e($countLine).'</p>'
            .'<p class="text-xs text-slate-600">'.e($lastLine).'</p>'
            .'<div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-slate-200">'
            .'<div class="h-full rounded-full bg-brand-600 transition-[width] duration-300" style="width: '.$pct.'%"></div>'
            .'</div></div>';

        $this->stream('aiTranslationProgress', $html, true);
    }

    private function authorizeAdmin(): void
    {
        if (! auth()->user()?->hasAnyRole(['admin', 'super-admin'])) {
            abort(403);
        }
    }

    /**
     * @return array<int, array{code: string, name: string, total: int, translated: int, missing: int, untranslated: int, coverage: int}>
     */
    public function buildLanguageOverview(): array
    {
        $loc = app(TranslationFileLocator::class);
        $source = $loc->load($this->module, 'en');
        $sourceCount = count($source);
        $languages = CountryInvoiceConfig::languages();
        $supported = config('app.supported_locales', ['en']);
        $rows = [];

        foreach ($languages as $code => $name) {
            if (! in_array($code, $supported, true)) {
                continue;
            }
            if ($code === 'en') {
                $rows[] = [
                    'code' => 'en',
                    'name' => $name,
                    'total' => $sourceCount,
                    'translated' => $sourceCount,
                    'missing' => 0,
                    'untranslated' => 0,
                    'coverage' => 100,
                ];
                continue;
            }

            $target = $loc->load($this->module, $code);
            $missing = 0;
            $untranslated = 0;

            foreach ($source as $k => $enVal) {
                if (! array_key_exists($k, $target) || $target[$k] === '') {
                    $missing++;
                } elseif ($target[$k] === $enVal) {
                    $untranslated++;
                }
            }

            $translated = $sourceCount - $missing - $untranslated;
            $coverage = $sourceCount > 0 ? (int) round(($translated / $sourceCount) * 100) : 0;

            $rows[] = [
                'code' => $code,
                'name' => $name,
                'total' => $sourceCount,
                'translated' => $translated,
                'missing' => $missing,
                'untranslated' => $untranslated,
                'coverage' => $coverage,
            ];
        }

        return $rows;
    }

    public function aiTranslateAllLanguages(TranslationFileLocator $loc = null): void
    {
        $this->authorizeAdmin();

        $supported = config('app.supported_locales', ['en']);
        $this->aiTargetLocales = array_values(array_filter($supported, fn ($c) => $c !== 'en'));
        $this->runAiAction($loc ?? app(TranslationFileLocator::class), $this->resolveTranslator(), 'untranslated');
    }

    public function aiTranslateSelectedLocales(): void
    {
        $this->authorizeAdmin();

        $selected = array_values(array_filter($this->selectedOverviewLocales, fn ($c) => $c !== '' && $c !== 'en'));
        if ($selected === []) {
            $this->addError('ai', __('Select at least one language to translate.'));

            return;
        }

        $this->aiTargetLocales = $selected;
        $this->runAiAction(app(TranslationFileLocator::class), $this->resolveTranslator(), 'untranslated');
        $this->selectedOverviewLocales = [];
    }

    public function toggleSelectAllIncomplete(): void
    {
        $overview = $this->buildLanguageOverview();
        $incompleteWithWork = [];
        foreach ($overview as $lang) {
            if ($lang['code'] !== 'en' && $lang['coverage'] < 100) {
                $incompleteWithWork[] = $lang['code'];
            }
        }

        if ($incompleteWithWork !== [] && empty(array_diff($incompleteWithWork, $this->selectedOverviewLocales))) {
            $this->selectedOverviewLocales = [];
        } else {
            $this->selectedOverviewLocales = $incompleteWithWork;
        }
    }

    public function render(): View
    {
        $supported = config('app.supported_locales', ['en']);
        $overview = $this->tab === 'overview' ? $this->buildLanguageOverview() : [];

        $providers = TranslationProviderResolver::available();
        $anyProviderConfigured = collect($providers)->contains('configured', true);

        return view('livewire.admin.translation-modules', [
            'modules' => app(TranslationFileLocator::class)->moduleOptions(),
            'locales' => CountryInvoiceConfig::languages(),
            'openAiConfigured' => $anyProviderConfigured,
            'aiLocaleChoices' => array_filter(
                CountryInvoiceConfig::languages(),
                fn (string $code): bool => $code !== 'en' && in_array($code, $supported, true),
                ARRAY_FILTER_USE_KEY
            ),
            'languageOverview' => $overview,
            'translationProviders' => $providers,
        ]);
    }
}
