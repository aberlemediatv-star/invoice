<div class="py-12">
    <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="ui-alert-success" role="status" aria-live="polite">{{ session('status') }}</div>
        @endif

        <div class="ui-card p-6">
            <h3 class="mb-4 text-lg font-semibold text-slate-900">{{ __('Connect portal') }}</h3>
            <p class="mb-4 text-sm text-slate-600">{{ __('Choose whether this portal collects incoming invoices (expenses) or outgoing invoices (revenue).') }}</p>
            <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input-label for="display_name" :value="__('Display name')" />
                    <x-text-input wire:model="display_name" id="display_name" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="invoice_direction" :value="__('Invoice direction')" />
                    <select wire:model="invoice_direction" id="invoice_direction" class="ui-input max-w-full">
                        @foreach(\App\Enums\InvoiceDirection::cases() as $dir)
                            <option value="{{ $dir->value }}">{{ $dir->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="collector_key" :value="__('Portal type')" />
                    <select wire:model="collector_key" id="collector_key" class="ui-input max-w-full">
                        @foreach($collectorGroups as $groupLabel => $options)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach($options as $value => $label)
                                    @php $tier = $collectorTiers[$value] ?? 'stub'; @endphp
                                    <option value="{{ $value }}">{{ $label }} — {{ __('collector.tier.'.$tier) }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="cred_email" :value="__('Login / email (stored encrypted)')" />
                    <x-text-input wire:model="cred_email" id="cred_email" class="mt-1 block w-full" autocomplete="off" />
                </div>
                <div>
                    <x-input-label for="cred_password" :value="__('Password')" />
                    <x-text-input wire:model="cred_password" id="cred_password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                </div>
                @if ($collector_key === 'cloudflare')
                    <div class="sm:col-span-2">
                        <x-input-label for="cred_account_id" :value="__('Cloudflare account ID (optional, for invoice list URL)')" />
                        <x-text-input wire:model="cred_account_id" id="cred_account_id" class="mt-1 block w-full font-mono text-sm" autocomplete="off" placeholder="32-char hex from dashboard URL" />
                    </div>
                @endif
                <div class="sm:col-span-2">
                    <x-primary-button type="submit">{{ __('Save portal') }}</x-primary-button>
                </div>
            </form>
        </div>

        @php
            $playwrightEnabled = (bool) config('services.playwright.enabled');
            $hasBrowserTier = collect($collectorTiers)->contains('browser');
            $isAdmin = auth()->user()?->hasAnyRole(['admin', 'super-admin']);
        @endphp
        @if($hasBrowserTier && ! $playwrightEnabled)
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                <p class="text-sm text-amber-900">
                    {{ __('Browser-tier collectors require Playwright to be enabled.') }}
                    @if($isAdmin)
                        <a href="{{ route('admin.integration-api-keys') }}" class="font-medium underline decoration-amber-400 hover:text-amber-900">{{ __('Admin: API keys') }}</a>
                    @else
                        {{ __('Ask an administrator to enable it under Admin: API keys.') }}
                    @endif
                </p>
            </div>
        @endif

        <div class="ui-table-shell">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Key') }}</th>
                        <th>{{ __('Integration') }}</th>
                        <th>{{ __('Direction') }}</th>
                        <th>{{ __('Last run') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($portals as $portal)
                        @php $ptier = $collectorTiers[$portal->collector_key] ?? 'stub'; @endphp
                        <tr>
                            <td class="!whitespace-normal">{{ $portal->display_name }}</td>
                            <td class="font-mono text-xs">{{ $portal->collector_key }}</td>
                            <td class="text-xs">
                                <span class="inline-flex rounded-full px-2 py-0.5 font-medium
                                    @if($ptier === 'api') bg-emerald-50 text-emerald-800
                                    @elseif($ptier === 'browser') bg-sky-50 text-sky-800
                                    @elseif($ptier === 'registry') bg-amber-50 text-amber-900
                                    @else bg-slate-100 text-slate-700 @endif">{{ __('collector.tier.'.$ptier) }}</span>
                            </td>
                            <td class="text-sm">{{ $portal->invoice_direction?->label() ?? '—' }}</td>
                            <td>{{ $portal->last_run_at?->diffForHumans() ?? '—' }}</td>
                            <td>
                                <button type="button" wire:click="runNow({{ $portal->id }})" class="font-medium text-brand-600 hover:text-brand-700 hover:underline">
                                    {{ __('Run now') }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="!whitespace-normal text-slate-500">{{ __('No portals for the current company.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
