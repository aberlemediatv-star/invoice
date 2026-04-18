<div class="py-12">
    <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="ui-card border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="ui-card p-6">
            <h3 class="mb-4 text-lg font-semibold text-slate-900">{{ __('Add currency') }}</h3>
            <form wire:submit="save" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <x-input-label for="code" :value="__('Code')" />
                    <x-text-input wire:model="code" id="code" class="mt-1 block w-full" maxlength="3" />
                    <x-input-error :messages="$errors->get('code')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="currency_name" :value="__('Name')" />
                    <x-text-input wire:model="currency_name" id="currency_name" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="symbol" :value="__('Symbol')" />
                    <x-text-input wire:model="symbol" id="symbol" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="decimal_places" :value="__('Decimals')" />
                    <x-text-input wire:model="decimal_places" id="decimal_places" type="number" min="0" max="8" class="mt-1 block w-full" />
                </div>
                <div class="sm:col-span-2 lg:col-span-4">
                    <x-primary-button type="submit">{{ __('Save currency') }}</x-primary-button>
                </div>
            </form>
        </div>

        <div class="ui-table-shell">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>{{ __('Code') }}</th>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Active') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($currencies as $c)
                        <tr>
                            <td class="font-mono">{{ $c->code }}</td>
                            <td class="!whitespace-normal">{{ $c->name }}</td>
                            <td>{{ $c->is_active ? __('Yes') : __('No') }}</td>
                            <td>
                                <button type="button" wire:click="toggle({{ $c->id }})" class="font-medium text-brand-600 hover:text-brand-700 hover:underline">
                                    {{ __('Toggle') }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="ui-card p-6">
            <h3 class="mb-4 text-lg font-semibold text-slate-900">{{ __('Exchange rates') }}</h3>
            <form wire:submit="saveRateSettings" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <x-input-label for="rates_base_code" :value="__('Base currency')" />
                    <select wire:model.live="rates_base_code" id="rates_base_code" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        @foreach($currencies as $c)
                            <option value="{{ $c->code }}">{{ $c->code }} - {{ $c->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('rates_base_code')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="sync_frequency" :value="__('Sync frequency')" />
                    <select wire:model="sync_frequency" id="sync_frequency" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="daily">{{ __('Daily') }}</option>
                        <option value="hourly">{{ __('Hourly') }}</option>
                    </select>
                    <x-input-error :messages="$errors->get('sync_frequency')" class="mt-2" />
                </div>
                <div class="sm:col-span-2 lg:col-span-4 flex gap-3">
                    <x-primary-button type="submit">{{ __('Save rate settings') }}</x-primary-button>
                    <button type="button" wire:click="syncRatesNow" wire:loading.attr="disabled" class="inline-flex items-center rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 disabled:opacity-50">
                        <span wire:loading.remove wire:target="syncRatesNow">{{ __('Sync now') }}</span>
                        <span wire:loading wire:target="syncRatesNow">{{ __('Syncing…') }}</span>
                    </button>
                </div>
            </form>

            <p class="mt-4 text-xs text-slate-600">
                {{ __('Rates shown are the latest synced values for base :base from Frankfurter API.', ['base' => strtoupper($rates_base_code)]) }}
                @if($latestRateDate)
                    {{ __('Latest date: :date.', ['date' => $latestRateDate]) }}
                @endif
            </p>

            <div class="mt-4 ui-table-shell">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th>{{ __('Quote') }}</th>
                            <th>{{ __('Currency') }}</th>
                            <th>{{ __('Rate') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Source') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($rates as $rate)
                            <tr>
                                <td class="font-mono">{{ $rate['quote_code'] }}</td>
                                <td class="!whitespace-normal">{{ $rate['quote_name'] }}</td>
                                <td class="font-mono">{{ $rate['rate'] }}</td>
                                <td>{{ $rate['rate_date'] }}</td>
                                <td>{{ $rate['source'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-slate-500">{{ __('No rates synced yet for this base currency.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
