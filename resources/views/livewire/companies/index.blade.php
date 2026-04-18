<div class="py-12">
    <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="ui-alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->has('merge'))
            <div class="ui-alert-error">{{ $errors->first('merge') }}</div>
        @endif
        <div class="ui-card p-6">
            <h3 class="mb-4 text-lg font-semibold text-slate-900">{{ __('Add company') }}</h3>
            <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="name" :value="__('Name')" />
                    <x-text-input wire:model="name" id="name" class="mt-1 block w-full" type="text" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="country_code" :value="__('Country (ISO2)')" />
                    <x-text-input wire:model="country_code" id="country_code" class="mt-1 block w-full" maxlength="2" />
                    <x-input-error :messages="$errors->get('country_code')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="default_locale" :value="__('Default locale')" />
                    <select wire:model="default_locale" id="default_locale" class="ui-input">
                        <x-locale-select-options />
                    </select>
                </div>
                <div>
                    <x-input-label for="base_currency_id" :value="__('Base currency')" />
                    <select wire:model="base_currency_id" id="base_currency_id" class="ui-input">
                        @foreach($currencies as $c)
                            <option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <x-primary-button type="submit">{{ __('Save company') }}</x-primary-button>
                </div>
            </form>
        </div>

        @if($billingCompanyId)
        <div class="ui-card p-6">
            <h3 class="mb-4 text-lg font-semibold text-slate-900">{{ __('Billing profile') }}</h3>
            <p class="mb-4 text-sm text-slate-500">{{ __('Seller details used on outgoing invoices and e-invoice XML.') }}</p>
            <form wire:submit="saveBillingProfile" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <x-input-label for="bp_legal_name" :value="__('Legal name')" />
                    <x-text-input wire:model="bp_legal_name" id="bp_legal_name" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="bp_vat_id" :value="__('VAT ID')" />
                    <x-text-input wire:model="bp_vat_id" id="bp_vat_id" class="mt-1 block w-full" placeholder="DE123456789" />
                </div>
                <div>
                    <x-input-label for="bp_tax_number" :value="__('Tax number')" />
                    <x-text-input wire:model="bp_tax_number" id="bp_tax_number" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="bp_registration_number" :value="__('Registration number')" />
                    <x-text-input wire:model="bp_registration_number" id="bp_registration_number" class="mt-1 block w-full" />
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <x-input-label for="bp_address_line1" :value="__('Address line 1')" />
                    <x-text-input wire:model="bp_address_line1" id="bp_address_line1" class="mt-1 block w-full" />
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <x-input-label for="bp_address_line2" :value="__('Address line 2')" />
                    <x-text-input wire:model="bp_address_line2" id="bp_address_line2" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="bp_postal_code" :value="__('Postal code')" />
                    <x-text-input wire:model="bp_postal_code" id="bp_postal_code" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="bp_city" :value="__('City')" />
                    <x-text-input wire:model="bp_city" id="bp_city" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="bp_state" :value="__('State / Region')" />
                    <x-text-input wire:model="bp_state" id="bp_state" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="bp_iban" :value="__('IBAN')" />
                    <x-text-input wire:model="bp_iban" id="bp_iban" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="bp_bic" :value="__('BIC')" />
                    <x-text-input wire:model="bp_bic" id="bp_bic" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="bp_phone" :value="__('Phone')" />
                    <x-text-input wire:model="bp_phone" id="bp_phone" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="bp_billing_email" :value="__('Billing e-mail')" />
                    <x-text-input wire:model="bp_billing_email" id="bp_billing_email" type="email" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="bp_website" :value="__('Website')" />
                    <x-text-input wire:model="bp_website" id="bp_website" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="bp_invoice_number_format" :value="__('Invoice number format')" />
                    <x-text-input wire:model="bp_invoice_number_format" id="bp_invoice_number_format" class="mt-1 block w-full" placeholder="OUT-{YEAR}-{SEQ:5}" />
                    <p class="mt-1 text-xs text-slate-500">{{ __('Placeholders: {YEAR}, {SEQ:N} (zero-padded sequence)') }}</p>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <x-primary-button type="submit">{{ __('Save billing profile') }}</x-primary-button>
                </div>
            </form>
        </div>
        @endif

        <div class="ui-table-shell">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Country') }}</th>
                        <th>{{ __('Currency') }}</th>
                        @if ($companies->count() > 1)
                            <th class="min-w-[14rem]">{{ __('Merge companies') }}</th>
                        @endif
                        <th></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($companies as $company)
                        <tr wire:key="company-row-{{ $company->id }}">
                            <td class="!whitespace-normal">{{ $company->name }}</td>
                            <td>{{ $company->country_code }}</td>
                            <td>{{ $company->baseCurrency?->code ?? '—' }}</td>
                            @if ($companies->count() > 1)
                                <td>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <select
                                            wire:model="mergeIntoBySourceId.{{ $company->id }}"
                                            class="ui-input max-w-xs text-sm"
                                            aria-label="{{ __('Merge into') }}"
                                        >
                                            <option value="">{{ __('Merge into') }}…</option>
                                            @foreach($companies as $c)
                                                @if ($c->id !== $company->id)
                                                    <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->country_code }})</option>
                                                @endif
                                            @endforeach
                                        </select>
                                        <button
                                            type="button"
                                            wire:click="mergeCompany({{ $company->id }})"
                                            wire:confirm="{{ __('This cannot be undone. All data moves to the selected company.') }}"
                                            class="rounded-md border border-amber-200 bg-amber-50 px-2 py-1 text-xs font-medium text-amber-900 hover:bg-amber-100"
                                        >
                                            {{ __('Merge') }}
                                        </button>
                                    </div>
                                </td>
                            @endif
                            <td>
                                @if(auth()->user()->current_company_id === $company->id)
                                    <span class="font-medium text-emerald-700">{{ __('Current') }}</span>
                                @else
                                    <button type="button" wire:click="switchCompany({{ $company->id }})" class="font-medium text-brand-600 hover:text-brand-700 hover:underline">
                                        {{ __('Switch') }}
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
