<div class="py-12">
    <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="ui-card border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="ui-card p-6">
            <h3 class="mb-4 text-lg font-semibold text-slate-900">{{ __('Outgoing invoice writer') }}</h3>
            <form wire:submit="save" class="space-y-6">
                {{-- Invoice meta --}}
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <x-input-label for="invoice_number" :value="__('Invoice number')" />
                        <x-text-input id="invoice_number" wire:model="invoice_number" class="mt-1 block w-full bg-slate-50 font-mono" readonly />
                        <p class="mt-1 text-xs text-slate-500">{{ __('Auto-generated') }}</p>
                        <x-input-error :messages="$errors->get('invoice_number')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="issued_at" :value="__('Issue date')" />
                        <x-text-input id="issued_at" type="date" wire:model="issued_at" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('issued_at')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="due_at" :value="__('Due date')" />
                        <x-text-input id="due_at" type="date" wire:model="due_at" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('due_at')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="currency_code" :value="__('Currency')" />
                        <x-text-input id="currency_code" wire:model="currency_code" maxlength="3" class="mt-1 block w-full uppercase" />
                        <x-input-error :messages="$errors->get('currency_code')" class="mt-2" />
                    </div>
                </div>

                {{-- Customer selector --}}
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <h4 class="mb-3 text-sm font-semibold text-slate-700">{{ __('Customer') }}</h4>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="relative sm:col-span-2 lg:col-span-3">
                            <x-input-label for="customer_search" :value="__('Search or enter customer name')" />
                            <div class="flex items-center gap-2">
                                <x-text-input id="customer_search" wire:model.live.debounce.300ms="customer_search" class="mt-1 block w-full" placeholder="{{ __('Type to search...') }}" />
                                @if($customer_id)
                                    <button type="button" wire:click="clearCustomer" class="mt-1 shrink-0 rounded-md border border-slate-300 px-2 py-1.5 text-xs text-slate-600 hover:bg-slate-100">{{ __('Clear') }}</button>
                                @endif
                            </div>
                            @if($customers->isNotEmpty() && !$customer_id)
                                <div class="absolute z-10 mt-1 w-full rounded-md border border-slate-200 bg-white shadow-lg">
                                    @foreach($customers as $c)
                                        <button type="button" wire:click="selectCustomer({{ $c->id }})" class="block w-full px-3 py-2 text-left text-sm hover:bg-slate-50">
                                            {{ $c->name }} <span class="text-slate-400">{{ $c->country_code }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="sm:col-span-2 lg:col-span-3">
                            <x-input-label for="customer_name" :value="__('Customer name')" />
                            <x-text-input id="customer_name" wire:model="customer_name" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('customer_name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="customer_tax_id" :value="__('Customer VAT / Tax ID')" />
                            <x-text-input id="customer_tax_id" wire:model="customer_tax_id" class="mt-1 block w-full" />
                        </div>
                        <div>
                            <x-input-label for="customer_country_code" :value="__('Customer country (ISO2)')" />
                            <x-text-input id="customer_country_code" wire:model="customer_country_code" maxlength="2" class="mt-1 block w-full uppercase" />
                        </div>
                        <div>
                            <x-input-label for="customer_address_line1" :value="__('Address line 1')" />
                            <x-text-input id="customer_address_line1" wire:model="customer_address_line1" class="mt-1 block w-full" />
                        </div>
                        <div>
                            <x-input-label for="customer_address_line2" :value="__('Address line 2')" />
                            <x-text-input id="customer_address_line2" wire:model="customer_address_line2" class="mt-1 block w-full" />
                        </div>
                        <div>
                            <x-input-label for="customer_address_postal_code" :value="__('Postal code')" />
                            <x-text-input id="customer_address_postal_code" wire:model="customer_address_postal_code" class="mt-1 block w-full" />
                        </div>
                        <div>
                            <x-input-label for="customer_address_city" :value="__('City')" />
                            <x-text-input id="customer_address_city" wire:model="customer_address_city" class="mt-1 block w-full" />
                        </div>

                        @if(!$customer_id)
                            <div class="sm:col-span-2 lg:col-span-3">
                                <label class="inline-flex items-center gap-2 text-sm">
                                    <input type="checkbox" wire:model="create_new_customer" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                                    {{ __('Save as new customer for future invoices') }}
                                </label>
                            </div>
                        @endif
                    </div>
                </div>

                @if($legislation === 'xrechnung')
                <div>
                    <x-input-label for="buyer_reference" :value="__('Buyer reference (Leitweg-ID)')" />
                    <x-text-input id="buyer_reference" wire:model="buyer_reference" class="mt-1 block w-full sm:max-w-md" placeholder="04011000-12345-67" />
                </div>
                @endif

                {{-- Line items --}}
                <div>
                    <h4 class="mb-3 text-sm font-semibold text-slate-700">{{ __('Line items') }}</h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                                    <th class="pb-2 pr-2" style="width: 30px;">#</th>
                                    <th class="pb-2 pr-2">{{ __('Description') }}</th>
                                    <th class="pb-2 pr-2" style="width: 80px;">{{ __('Qty') }}</th>
                                    <th class="pb-2 pr-2" style="width: 110px;">{{ __('Unit price') }}</th>
                                    <th class="pb-2 pr-2" style="width: 90px;">{{ __('Tax %') }}</th>
                                    <th class="pb-2 pr-2" style="width: 70px;">{{ __('Cat.') }}</th>
                                    <th class="pb-2" style="width: 40px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($lines as $i => $line)
                                <tr wire:key="line-{{ $i }}" class="border-b border-slate-100">
                                    <td class="py-2 pr-2 text-slate-400">{{ $i + 1 }}</td>
                                    <td class="py-2 pr-2">
                                        <input type="text" wire:model="lines.{{ $i }}.description" class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500" />
                                        <x-input-error :messages="$errors->get('lines.'.$i.'.description')" class="mt-1" />
                                    </td>
                                    <td class="py-2 pr-2">
                                        <input type="text" wire:model="lines.{{ $i }}.quantity" class="w-full rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500" />
                                        <x-input-error :messages="$errors->get('lines.'.$i.'.quantity')" class="mt-1" />
                                    </td>
                                    <td class="py-2 pr-2">
                                        <input type="text" wire:model="lines.{{ $i }}.unit_price" class="w-full rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500" placeholder="0.00" />
                                        <x-input-error :messages="$errors->get('lines.'.$i.'.unit_price')" class="mt-1" />
                                    </td>
                                    <td class="py-2 pr-2">
                                        <input type="number" step="0.01" wire:model="lines.{{ $i }}.tax_rate_percent" class="w-full rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500" />
                                    </td>
                                    <td class="py-2 pr-2">
                                        <select wire:model="lines.{{ $i }}.tax_category" class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                            <option value="S">S</option>
                                            <option value="Z">Z</option>
                                            <option value="E">E</option>
                                            <option value="AE">AE</option>
                                            <option value="K">K</option>
                                            <option value="G">G</option>
                                            <option value="O">O</option>
                                            <option value="L">L</option>
                                            <option value="M">M</option>
                                        </select>
                                    </td>
                                    <td class="py-2">
                                        @if(count($lines) > 1)
                                        <button type="button" wire:click="removeLine({{ $i }})" class="text-slate-400 hover:text-red-500" title="{{ __('Remove') }}">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <button type="button" wire:click="addLine" class="mt-2 inline-flex items-center gap-1 rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 shadow-sm hover:bg-slate-50">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        {{ __('Add line') }}
                    </button>
                </div>

                {{-- Settings row --}}
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <x-input-label for="language" :value="__('Language')" />
                        <select id="language" wire:model="language" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            @foreach($availableLanguages as $code => $name)
                                <option value="{{ $code }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="legislation" :value="__('E-invoice profile')" />
                        <select id="legislation" wire:model.live="legislation" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            @foreach($availableLegislations as $key => $meta)
                                <option value="{{ $key }}">{{ $meta['label'] }} — {{ $meta['region'] }}</option>
                            @endforeach
                        </select>
                        @if(isset($availableLegislations[$legislation]))
                            <p class="mt-1 text-xs text-slate-500">{{ $availableLegislations[$legislation]['description'] }}</p>
                        @endif
                    </div>
                    <div>
                        <x-input-label for="output_format" :value="__('Output')" />
                        <select id="output_format" wire:model="output_format" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            <option value="both">{{ __('PDF + E-Invoice XML') }}</option>
                            <option value="pdf">{{ __('PDF only') }}</option>
                            <option value="einvoice">{{ __('E-Invoice XML only') }}</option>
                        </select>
                    </div>
                    <div>
                        <x-input-label for="logo" :value="__('Company logo')" />
                        <input id="logo" type="file" wire:model="logo" class="mt-1 block w-full text-sm text-slate-700" accept=".png,.jpg,.jpeg,.webp" />
                        <x-input-error :messages="$errors->get('logo')" class="mt-2" />
                    </div>
                </div>

                @if($logoPath)
                    <div class="flex items-center gap-2 text-sm text-slate-600">
                        <span>{{ __('A company logo is currently saved and will be used in PDFs.') }}</span>
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" wire:model="remove_logo" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                            <span>{{ __('Remove logo') }}</span>
                        </label>
                    </div>
                @endif

                <div>
                    <x-primary-button type="submit">{{ __('Create outgoing invoice') }}</x-primary-button>
                </div>
            </form>
        </div>

        {{-- Recent outgoing invoices --}}
        <div class="ui-table-shell">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>{{ __('Invoice') }}</th>
                        <th>{{ __('Customer') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Net') }}</th>
                        <th>{{ __('Tax') }}</th>
                        <th>{{ __('Gross') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Files') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($recent as $inv)
                        <tr>
                            <td class="font-mono">{{ $inv->invoice_number }}</td>
                            <td>{{ $inv->supplier_name }}</td>
                            <td>{{ $inv->issued_at?->format('Y-m-d') }}</td>
                            <td class="text-right">{{ $inv->net_amount !== null ? number_format((float)$inv->net_amount, 2, ',', '.') : '—' }}</td>
                            <td class="text-right">{{ $inv->tax_amount !== null ? number_format((float)$inv->tax_amount, 2, ',', '.') : '—' }}</td>
                            <td class="text-right font-medium">{{ $inv->gross_amount !== null ? number_format((float)$inv->gross_amount, 2, ',', '.') : '—' }} {{ $inv->currency_code }}</td>
                            <td><span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">{{ ucfirst($inv->status) }}</span></td>
                            <td class="flex gap-3">
                                @if($inv->pdf_path)
                                    <a href="{{ route('invoices.pdf', $inv) }}" target="_blank" class="text-brand-700 hover:underline">{{ __('PDF') }}</a>
                                @endif
                                @if($inv->xml_path)
                                    <a href="{{ route('invoices.xml', $inv) }}" target="_blank" class="text-brand-700 hover:underline">{{ __('XML') }}</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-slate-500">{{ __('No outgoing invoices generated yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
