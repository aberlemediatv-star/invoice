@php
    $aiWireTargets = 'aiTranslateUntranslated,aiTranslateMissing,aiRetranslateAll,aiTranslateSelected,aiTranslateAllLanguages,aiTranslateSelectedLocales,aiFillNext';
@endphp

<div class="space-y-8">
    @if (session('status'))
        <div class="ui-alert-success">{{ session('status') }}</div>
    @endif

    <div
        wire:loading.delay.shortest
        wire:target="{{ $aiWireTargets }}"
        class="flex items-center gap-3 rounded-xl border border-brand-200 bg-brand-50/90 px-4 py-3 text-sm text-brand-950 shadow-sm"
    >
        <svg class="h-5 w-5 shrink-0 animate-spin text-brand-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <span class="font-medium">{{ __('Translating…') }}</span>
        <span class="text-xs text-brand-800/80">{{ __('This can take several minutes for many languages — progress updates below.') }}</span>
    </div>

    <div wire:stream="aiTranslationProgress" class="min-h-0"></div>

    <header class="space-y-2">
        <h2 class="text-lg font-medium text-slate-900">{{ __('Admin: translation modules') }}</h2>
        <p class="text-sm text-slate-600">{{ __('Edit JSON translation files by module and locale. Core uses lang/{locale}.json; feature modules use lang/modules/{slug}/{locale}.json.') }}</p>
    </header>

    <div class="flex flex-wrap gap-4">
        <div class="min-w-[12rem] flex-1 space-y-1">
            <x-input-label for="tm-module" :value="__('Module')" />
            <select id="tm-module" wire:model.live="module" class="ui-input w-full">
                @foreach($modules as $slug => $label)
                    <option value="{{ $slug }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        @if ($tab !== 'overview')
            <div class="min-w-[12rem] flex-1 space-y-1">
                <x-input-label for="tm-locale" :value="__('Language')" />
                <select id="tm-locale" wire:model.live="locale" class="ui-input w-full">
                    @foreach($locales as $code => $native)
                        <option value="{{ $code }}">{{ $native }} ({{ $code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[12rem] flex-[2] space-y-1">
                <x-input-label for="tm-search" :value="__('Search')" />
                <input
                    id="tm-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Filter by key or value') }}"
                    class="ui-input w-full"
                />
            </div>
        @endif
    </div>

    <div class="border-b border-slate-200">
        <nav class="-mb-px flex gap-4" aria-label="{{ __('Translation editor mode') }}">
            <button
                type="button"
                wire:click="$set('tab', 'overview')"
                class="border-b-2 px-1 py-2 text-sm font-medium transition {{ $tab === 'overview' ? 'border-brand-600 text-brand-800' : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900' }}"
            >
                {{ __('Language overview') }}
            </button>
            <button
                type="button"
                wire:click="$set('tab', 'manual')"
                class="border-b-2 px-1 py-2 text-sm font-medium transition {{ $tab === 'manual' ? 'border-brand-600 text-brand-800' : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900' }}"
            >
                {{ __('Manual editing') }}
            </button>
            <button
                type="button"
                wire:click="$set('tab', 'ai')"
                class="border-b-2 px-1 py-2 text-sm font-medium transition {{ $tab === 'ai' ? 'border-brand-600 text-brand-800' : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900' }}"
            >
                {{ __('AI translation') }}
            </button>
        </nav>
    </div>

    @if ($tab === 'overview')
        <div class="space-y-5">
            @error('ai')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
            @error('aiTargetLocales')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror

            <div class="overflow-x-auto rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="w-10 px-2 py-2.5 text-center">
                                <button type="button" wire:click="toggleSelectAllIncomplete" class="text-slate-500 hover:text-slate-800" title="{{ __('Select all incomplete') }}">
                                    <svg class="mx-auto h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                </button>
                            </th>
                            <th scope="col" class="px-3 py-2.5 text-left font-semibold text-slate-700">{{ __('Language') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-left font-semibold text-slate-700">{{ __('Code') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-semibold text-slate-700">{{ __('Total keys') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-semibold text-slate-700">{{ __('Translated') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-semibold text-slate-700">{{ __('Untranslated') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-semibold text-slate-700">{{ __('Missing') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-left font-semibold text-slate-700">{{ __('Coverage') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-semibold text-slate-700">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($languageOverview as $lang)
                            <tr class="{{ $lang['code'] === 'en' ? 'bg-brand-50/40' : '' }}">
                                <td class="px-2 py-2 text-center">
                                    @if ($lang['code'] !== 'en')
                                        <input
                                            type="checkbox"
                                            wire:model.live="selectedOverviewLocales"
                                            value="{{ $lang['code'] }}"
                                            class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                        />
                                    @endif
                                </td>
                                <td class="px-3 py-2 font-medium text-slate-900">{{ $lang['name'] }}</td>
                                <td class="px-3 py-2 font-mono text-xs text-slate-500">{{ $lang['code'] }}</td>
                                <td class="px-3 py-2 text-right tabular-nums text-slate-700">{{ $lang['total'] }}</td>
                                <td class="px-3 py-2 text-right tabular-nums text-emerald-700">{{ $lang['translated'] }}</td>
                                <td class="px-3 py-2 text-right tabular-nums {{ $lang['untranslated'] > 0 ? 'text-amber-700' : 'text-slate-400' }}">{{ $lang['untranslated'] }}</td>
                                <td class="px-3 py-2 text-right tabular-nums {{ $lang['missing'] > 0 ? 'text-red-600' : 'text-slate-400' }}">{{ $lang['missing'] }}</td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 w-20 overflow-hidden rounded-full bg-slate-200">
                                            <div
                                                class="h-full rounded-full {{ $lang['coverage'] === 100 ? 'bg-emerald-500' : ($lang['coverage'] >= 60 ? 'bg-amber-500' : 'bg-red-500') }}"
                                                style="width: {{ $lang['coverage'] }}%"
                                            ></div>
                                        </div>
                                        <span class="text-xs tabular-nums text-slate-600">{{ $lang['coverage'] }}%</span>
                                    </div>
                                </td>
                                <td class="px-3 py-2 text-right">
                                    @if ($lang['code'] !== 'en')
                                        <button
                                            type="button"
                                            wire:click="editLanguage('{{ $lang['code'] }}')"
                                            class="text-xs font-medium text-brand-700 hover:text-brand-900"
                                        >
                                            {{ __('Edit') }}
                                        </button>
                                    @else
                                        <span class="text-xs text-slate-400">{{ __('Source') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if (count($selectedOverviewLocales) > 0)
                <div class="flex flex-wrap items-center gap-3 rounded-lg border border-brand-200 bg-brand-50/60 px-4 py-3">
                    <span class="text-sm font-medium text-brand-900">
                        {{ trans_choice(':count language selected|:count languages selected', count($selectedOverviewLocales), ['count' => count($selectedOverviewLocales)]) }}
                    </span>
                    <select wire:model.live="translationProvider" class="ui-input w-auto text-sm">
                        @foreach ($translationProviders as $pid => $prov)
                            <option value="{{ $pid }}" @disabled(! $prov['configured'])>
                                {{ $prov['label'] }}{{ ! $prov['configured'] ? ' ('.__('no key').')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <x-primary-button
                        type="button"
                        wire:click="aiTranslateSelectedLocales"
                        wire:loading.attr="disabled"
                    >
                        <span wire:loading.remove wire:target="aiTranslateSelectedLocales">{{ __('Translate selected') }}</span>
                        <span wire:loading wire:target="aiTranslateSelectedLocales">{{ __('Translating…') }}</span>
                    </x-primary-button>
                    <button type="button" wire:click="clearOverviewSelection" class="text-xs text-slate-600 hover:text-slate-900">{{ __('Clear selection') }}</button>
                </div>
            @endif

            <div class="rounded-lg border border-slate-200 bg-slate-50/80 p-4 space-y-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-1">
                        <p class="text-sm font-medium text-slate-900">{{ __('Bulk AI translation') }}</p>
                        <p class="text-xs text-slate-500">{{ __('Translate untranslated strings across all languages at once (English as source).') }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <select wire:model.live="translationProvider" class="ui-input w-auto text-sm">
                            @foreach ($translationProviders as $pid => $prov)
                                <option value="{{ $pid }}" @disabled(! $prov['configured'])>
                                    {{ $prov['label'] }}{{ ! $prov['configured'] ? ' ('.__('no key').')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <x-primary-button
                            type="button"
                            wire:click="aiTranslateAllLanguages"
                            wire:confirm="{{ __('This will AI-translate all untranslated strings for every non-English language in this module. This can take a while. Continue?') }}"
                            wire:loading.attr="disabled"
                        >
                            <span wire:loading.remove wire:target="aiTranslateAllLanguages">{{ __('Translate all languages') }}</span>
                            <span wire:loading wire:target="aiTranslateAllLanguages">{{ __('Translating…') }}</span>
                        </x-primary-button>
                    </div>
                </div>
            </div>
        </div>
    @elseif ($tab === 'manual')
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="toggleSelectAllOnPage" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
                {{ __('Select all on page') }}
            </button>
            <button type="button" wire:click="clearKeySelection" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
                {{ __('Clear key selection') }}
            </button>
            <x-primary-button type="button" wire:click="aiTranslateSelected" wire:loading.attr="disabled" :disabled="! $openAiConfigured">
                {{ __('Translate selected keys with AI') }}
            </x-primary-button>
            @error('selectedKeys')
                <span class="text-sm text-red-600">{{ $message }}</span>
            @enderror
            @error('ai')
                <span class="text-sm text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <form wire:submit="save" class="space-y-6">
            @if ($values === [])
                <p class="text-sm text-slate-600">{{ __('No strings match this filter, or the locale file is empty. Choose another locale or use AI (from English) to fill a new file.') }}</p>
            @else
                <div class="overflow-x-auto rounded-lg border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="w-10 px-2 py-2 text-center font-semibold text-slate-700" title="{{ __('Selection for bulk AI') }}">
                                    <span class="sr-only">{{ __('Select') }}</span>
                                </th>
                                <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-700">{{ __('Key') }}</th>
                                <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-700">{{ __('Value') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($values as $key => $val)
                                <tr wire:key="tm-{{ $module }}-{{ $locale }}-{{ md5($key) }}">
                                    <td class="px-2 py-2 text-center align-top">
                                        <input type="checkbox" wire:model="selectedKeys" value="{{ $key }}" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                                    </td>
                                    <td class="align-top px-3 py-2 font-mono text-xs text-slate-600 whitespace-pre-wrap break-all max-w-xs">{{ $key }}</td>
                                    <td class="px-3 py-2">
                                        <textarea
                                            wire:model="values.{{ $key }}"
                                            rows="2"
                                            class="ui-input w-full font-mono text-xs"
                                        ></textarea>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($lastPage > 1)
                <div class="flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600">
                    <span>{{ __('Page :page of :pages', ['page' => $page, 'pages' => $lastPage]) }}</span>
                    <div class="flex gap-2">
                        <button type="button" wire:click="gotoPage({{ $page - 1 }})" @disabled($page <= 1) class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40">{{ __('Previous') }}</button>
                        <button type="button" wire:click="gotoPage({{ $page + 1 }})" @disabled($page >= $lastPage) class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40">{{ __('Next') }}</button>
                    </div>
                </div>
            @endif

            <div class="flex justify-end">
                <x-primary-button type="submit" wire:loading.attr="disabled">
                    {{ __('Save') }}
                </x-primary-button>
            </div>
        </form>
    @else
        <div class="space-y-5 rounded-lg border border-slate-200 bg-slate-50/80 p-5">
            <p class="text-sm text-slate-700">{{ __('AI uses English (en) as the source. Up to :n keys per API batch; each run performs at most :m batches total (all target languages combined).', ['n' => 22, 'm' => 20]) }}</p>

            <div class="space-y-2">
                <x-input-label :value="__('Translation provider')" />
                <div class="flex flex-wrap items-center gap-3">
                    <select wire:model.live="translationProvider" class="ui-input w-auto text-sm">
                        @foreach ($translationProviders as $pid => $prov)
                            <option value="{{ $pid }}" @disabled(! $prov['configured'])>
                                {{ $prov['label'] }}{{ ! $prov['configured'] ? ' ('.__('no key').')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <span class="text-xs text-slate-500">
                        @if ($translationProvider === 'mymemory')
                            {{ __('Free, no key required. 5k chars/day (50k with email in .env).') }}
                        @elseif ($translationProvider === 'google-free')
                            {{ __('Google Translate (unofficial). Free, no key. May be rate-limited.') }}
                        @elseif ($translationProvider === 'lingva')
                            {{ __('Lingva — open-source Google Translate proxy. Free, no key.') }}
                        @elseif ($translationProvider === 'deepl')
                            {{ __('DeepL API. Free tier: 500k chars/month.') }}
                        @else
                            {{ __('OpenAI GPT. Best quality for UI strings.') }}
                        @endif
                    </span>
                </div>
            </div>

            <div class="space-y-2">
                <x-input-label :value="__('Target languages for AI')" />
                <p class="text-xs text-slate-500">{{ __('If none are checked, the Language dropdown is used when it is not English.') }}</p>
                <div class="flex flex-wrap gap-x-4 gap-y-2">
                    @foreach($aiLocaleChoices as $code => $native)
                        <label class="inline-flex items-center gap-2 text-sm text-slate-800">
                            <input type="checkbox" wire:model="aiTargetLocales" value="{{ $code }}" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                            <span>{{ $native }} ({{ $code }})</span>
                        </label>
                    @endforeach
                </div>
                @error('aiTargetLocales')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            @error('source')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
            @error('ai')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror

            <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                <x-primary-button type="button" wire:click="aiTranslateUntranslated" wire:loading.attr="disabled" :disabled="! $openAiConfigured">
                    <span wire:loading.remove wire:target="aiTranslateUntranslated">{{ __('Translate untranslated strings') }}</span>
                    <span wire:loading wire:target="aiTranslateUntranslated">{{ __('Translating…') }}</span>
                </x-primary-button>
                <x-primary-button type="button" wire:click="aiTranslateMissing" wire:loading.attr="disabled" :disabled="! $openAiConfigured">
                    <span wire:loading.remove wire:target="aiTranslateMissing">{{ __('Translate missing strings only') }}</span>
                    <span wire:loading wire:target="aiTranslateMissing">{{ __('Translating…') }}</span>
                </x-primary-button>
                <x-primary-button type="button" wire:click="aiTranslateSelected" wire:loading.attr="disabled" :disabled="! $openAiConfigured">
                    <span wire:loading.remove wire:target="aiTranslateSelected">{{ __('Translate selected keys with AI') }}</span>
                    <span wire:loading wire:target="aiTranslateSelected">{{ __('Translating…') }}</span>
                </x-primary-button>
                <x-primary-button
                    type="button"
                    wire:click="aiRetranslateAll"
                    wire:confirm="{{ __('This overwrites existing translations in this module for the chosen languages using English as the source. Continue?') }}"
                    wire:loading.attr="disabled"
                    :disabled="! $openAiConfigured"
                >
                    <span wire:loading.remove wire:target="aiRetranslateAll">{{ __('Retranslate all from English') }}</span>
                    <span wire:loading wire:target="aiRetranslateAll">{{ __('Translating…') }}</span>
                </x-primary-button>
            </div>
            @error('selectedKeys')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
            <p class="text-xs text-slate-500">{{ __('Untranslated: value still equals English. Missing: key absent in the file or empty value.') }}</p>
        </div>
    @endif
</div>
