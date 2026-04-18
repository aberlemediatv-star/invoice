<div class="py-12"
    @if($ocr_poll_token)
        wire:poll.2s="pollOcrPreviewResult"
    @endif
>
    <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="ui-alert-success" role="status" aria-live="polite">{{ session('status') }}</div>
        @endif

        <div class="ui-card flex flex-wrap items-end gap-4 p-6">
            <div class="flex flex-wrap items-end gap-4">
                <div>
                    <x-input-label for="from" :value="__('From')" />
                    <x-text-input wire:model.live="from" id="from" type="date" class="mt-1 block" />
                </div>
                <div>
                    <x-input-label for="to" :value="__('To')" />
                    <x-text-input wire:model.live="to" id="to" type="date" class="mt-1 block" />
                </div>
                <div>
                    <x-input-label for="layout" :value="__('View')" />
                    <select wire:model.live="layout" id="layout" class="ui-input mt-1 block">
                        <option value="list">{{ __('List only') }}</option>
                        <option value="split">{{ __('List + PDF preview') }}</option>
                        <option value="month">{{ __('Calendar & month tiles') }}</option>
                    </select>
                </div>
                @if(auth()->user()->current_company_id)
                    <div>
                        <x-input-label for="payment_focus" :value="__('Payment / due')" />
                        <select wire:model.live="payment_focus" id="payment_focus" class="ui-input mt-1 block min-w-[11rem]">
                            <option value="">{{ __('All') }}</option>
                            <option value="unpaid">{{ __('Unpaid only') }}</option>
                            <option value="overdue">{{ __('Overdue') }}</option>
                            <option value="due_soon">{{ __('Due within 14 days') }}</option>
                        </select>
                    </div>
                @endif
            </div>
            @if(auth()->user()->current_company_id)
                <div class="flex flex-wrap gap-2">
                    <button type="button" wire:click="openComposer"
                            class="inline-flex items-center rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white shadow-ui transition hover:bg-brand-700">
                        {{ __('Add invoice manually') }}
                    </button>
                    <a href="{{ route('invoices.zip', ['company_id' => auth()->user()->current_company_id, 'from' => $from, 'to' => $to]) }}"
                       class="inline-flex items-center rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white shadow-ui transition hover:bg-slate-700">
                        {{ __('Download ZIP') }}
                    </a>
                    <div x-data="{
                            exportType: 'datev',
                            exportUrls: {
                                datev: '{{ route('exports.invoices.datev') }}',
                                xero: '{{ route('exports.invoices.accounting', ['format' => 'xero']) }}',
                                lexoffice: '{{ route('exports.invoices.accounting', ['format' => 'lexoffice']) }}',
                                sage: '{{ route('exports.invoices.accounting', ['format' => 'sage']) }}',
                                sage_intacct: '{{ route('exports.invoices.accounting', ['format' => 'sage_intacct']) }}',
                                sage_50: '{{ route('exports.invoices.accounting', ['format' => 'sage_50']) }}',
                                sage_200: '{{ route('exports.invoices.accounting', ['format' => 'sage_200']) }}',
                                lexware: '{{ route('exports.invoices.accounting', ['format' => 'lexware']) }}',
                                quickbooks_desktop: '{{ route('exports.invoices.accounting', ['format' => 'quickbooks_desktop']) }}',
                                freeagent: '{{ route('exports.invoices.accounting', ['format' => 'freeagent']) }}',
                                moneybird: '{{ route('exports.invoices.accounting', ['format' => 'moneybird']) }}',
                                bexio: '{{ route('exports.invoices.accounting', ['format' => 'bexio']) }}',
                                universal: '{{ route('exports.invoices.accounting', ['format' => 'universal']) }}',
                                json: '{{ route('exports.invoices.json') }}',
                            },
                            runExport() {
                                const base = this.exportUrls[this.exportType];
                                if (!base) return;
                                const from = document.getElementById('from')?.value ?? '';
                                const to = document.getElementById('to')?.value ?? '';
                                const params = new URLSearchParams();
                                if (from) params.set('from', from);
                                if (to) params.set('to', to);
                                const query = params.toString();
                                window.location.href = query ? `${base}?${query}` : base;
                            }
                        }"
                        class="flex flex-wrap items-center gap-2">
                        <label for="invoice_export_type" class="sr-only">{{ __('Export format') }}</label>
                        <select id="invoice_export_type" x-model="exportType" class="ui-input min-w-[16rem]">
                            <option value="datev">{{ __('DATEV CSV') }}</option>
                            <option value="xero">{{ __('Xero CSV') }}</option>
                            <option value="lexoffice">{{ __('lexoffice CSV') }}</option>
                            <option value="sage">{{ __('Sage CSV') }}</option>
                            <option value="sage_intacct">{{ __('Sage Intacct CSV') }}</option>
                            <option value="sage_50">{{ __('Sage 50 CSV') }}</option>
                            <option value="sage_200">{{ __('Sage 200 CSV') }}</option>
                            <option value="lexware">{{ __('Lexware CSV') }}</option>
                            <option value="quickbooks_desktop">{{ __('QuickBooks Desktop CSV') }}</option>
                            <option value="freeagent">{{ __('FreeAgent CSV') }}</option>
                            <option value="moneybird">{{ __('Moneybird CSV') }}</option>
                            <option value="bexio">{{ __('bexio CSV') }}</option>
                            <option value="universal">{{ __('Universal CSV') }}</option>
                            <option value="json">{{ __('JSON') }}</option>
                        </select>
                        <button type="button"
                                x-on:click="runExport()"
                                class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-ui transition hover:bg-slate-50">
                            {{ __('Download') }}
                        </button>
                    </div>
                </div>
                <p class="w-full text-xs text-slate-600">{{ __('Accounting CSV hint') }}</p>
            @endif
        </div>

        @if(auth()->user()->current_company_id && count($selectedInvoiceIds) > 0)
            <div class="ui-card flex flex-wrap items-center gap-3 border-brand-200 bg-brand-50/50 px-4 py-3 text-sm">
                <span class="font-medium text-slate-800">{{ __(':count selected', ['count' => count($selectedInvoiceIds)]) }}</span>
                <button type="button" wire:click="bulkMarkPaid"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center rounded-lg bg-emerald-600 px-3 py-1.5 text-sm font-medium text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50">
                    <span wire:loading.remove wire:target="bulkMarkPaid">{{ __('Mark as paid') }}</span>
                    <span wire:loading wire:target="bulkMarkPaid">{{ __('Saving…') }}</span>
                </button>
                <button type="button" wire:click="selectCurrentPageOnly({{ json_encode($invoices->pluck('id')->values()->all()) }})"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    {{ __('Select page') }}
                </button>
                <button type="button" wire:click="clearInvoiceSelection"
                        class="text-sm font-medium text-slate-600 underline decoration-slate-300 hover:text-slate-900">
                    {{ __('Clear selection') }}
                </button>
            </div>
        @endif

        @if($layout === 'month')
            <div class="ui-card space-y-6 p-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button" wire:click="goPrevMonth" title="{{ __('Previous month') }}"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50">
                            <span class="sr-only">{{ __('Previous month') }}</span>
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                        </button>
                        <h2 class="text-lg font-semibold text-slate-900">{{ $calendarMonthTitle }}</h2>
                        <button type="button" wire:click="goNextMonth" title="{{ __('Next month') }}"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50">
                            <span class="sr-only">{{ __('Next month') }}</span>
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                        </button>
                    </div>
                    <div>
                        <x-input-label for="calendar_year" :value="__('Year')" />
                        <x-text-input wire:model.live="calendar_year" id="calendar_year" type="number" min="2000" max="2100" class="mt-1 w-28" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                    @foreach($calendarYearTiles as $tile)
                        <button type="button" wire:click="jumpToMonth({{ $tile['month'] }})"
                                class="rounded-xl border p-3 text-left transition hover:border-brand-300 hover:bg-brand-50/50 @if((int) $calendar_month === (int) $tile['month']) border-brand-500 bg-brand-50/60 ring-1 ring-brand-200 @else border-slate-200 bg-white @endif">
                            <div class="text-xs font-medium capitalize text-slate-500">{{ $tile['label'] }}</div>
                            <div class="mt-1 text-2xl font-semibold tabular-nums text-slate-900">{{ $tile['count'] }}</div>
                            <div class="text-xs tabular-nums text-slate-600">{{ number_format((float) $tile['total'], 2, ',', '.') }}</div>
                        </button>
                    @endforeach
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[36rem] border-collapse">
                        <thead>
                            <tr>
                                @foreach($calendarWeekdayLabels as $wlabel)
                                    <th class="w-[14.28%] pb-2 text-center text-xs font-medium uppercase tracking-wide text-slate-500">{{ $wlabel }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($calendarWeeks as $week)
                                <tr>
                                    @foreach($week as $cell)
                                        <td class="p-1 align-top">
                                            @if(!empty($cell['in_month']) && $cell['ymd'])
                                                <button type="button" wire:click="selectCalendarDay('{{ $cell['ymd'] }}')"
                                                        class="flex min-h-[4.25rem] w-full flex-col rounded-lg border p-2 text-left transition @if($calendar_selected_day === $cell['ymd']) border-brand-500 bg-brand-50 @elseif(($cell['count'] ?? 0) > 0) border-slate-200 bg-white hover:bg-slate-50 @else border-transparent text-slate-400 hover:bg-slate-50/80 @endif">
                                                    <span class="text-sm font-medium tabular-nums text-slate-800">{{ $cell['day'] }}</span>
                                                    @if(($cell['count'] ?? 0) > 0)
                                                        <span class="mt-auto text-xs font-semibold text-brand-700">{{ $cell['count'] }}</span>
                                                    @endif
                                                </button>
                                            @else
                                                <div class="min-h-[4.25rem]"></div>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="text-sm text-slate-600">
                    @if($calendar_selected_day)
                        {{ __('Invoices for :date', ['date' => $calendar_selected_day]) }}
                    @else
                        {{ __('Invoices in :period', ['period' => $calendarMonthTitle]) }}
                    @endif
                </p>
            </div>
        @endif

        <div class="@if($layout === 'split') lg:grid lg:grid-cols-2 lg:gap-6 lg:items-start @endif">
            <div class="min-w-0">
                <div class="ui-table-shell overflow-x-auto">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                @if(auth()->user()->current_company_id)
                                    <th class="w-10" aria-label="{{ __('Select') }}"></th>
                                @endif
                                <th>{{ __('Number') }}</th>
                                <th>{{ __('Supplier') }}</th>
                                <th>{{ __('Direction') }}</th>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Due') }}</th>
                                <th>{{ __('Amount') }}</th>
                                <th>{{ __('Currency') }}</th>
                                <th>{{ __('Base amount') }}</th>
                                <th>{{ __('Payment') }}</th>
                                <th class="w-28"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($invoices as $inv)
                                @if($editingId === $inv->id && $layout !== 'split')
                                    <tr class="bg-brand-50/60">
                                        @if(auth()->user()->current_company_id)
                                            <td></td>
                                        @endif
                                        <td><x-text-input wire:model.defer="edit_invoice_number" class="w-full text-xs" /></td>
                                        <td><x-text-input wire:model.defer="edit_supplier_name" class="w-full text-xs" /></td>
                                        <td>
                                            <select wire:model.defer="edit_invoice_direction" class="ui-input w-full text-xs">
                                                @foreach(\App\Enums\InvoiceDirection::cases() as $dir)
                                                    <option value="{{ $dir->value }}">{{ $dir->label() }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td><x-text-input wire:model.defer="edit_issued_at" type="date" class="w-full text-xs" /></td>
                                        <td><x-text-input wire:model.defer="edit_due_at" type="date" class="w-full text-xs" /></td>
                                        <td><x-text-input wire:model.defer="edit_amount" class="w-full text-xs" placeholder="0,00" /></td>
                                        <td><x-text-input wire:model.defer="edit_currency_code" maxlength="3" class="w-full text-xs uppercase" /></td>
                                        <td class="text-slate-500">—</td>
                                        <td>
                                            <select wire:model.defer="edit_payment_status" class="ui-input w-full text-xs">
                                                <option value="unpaid">{{ __('Unpaid') }}</option>
                                                <option value="paid">{{ __('Paid') }}</option>
                                            </select>
                                        </td>
                                        <td class="flex items-center gap-1">
                                            <button type="button" wire:click="saveEditing" title="{{ __('Save') }}"
                                                    class="rounded p-1 text-brand-600 hover:bg-brand-100">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                            </button>
                                            <button type="button" wire:click="cancelEditing" title="{{ __('Cancel') }}"
                                                    class="rounded p-1 text-slate-400 hover:bg-slate-100">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                            </button>
                                        </td>
                                    </tr>
                                @else
                                    <tr @if($layout === 'split')
                                            wire:click="selectPreview({{ $inv->id }})"
                                            class="cursor-pointer transition hover:bg-slate-50 @if($previewId === $inv->id) bg-brand-50/80 @endif"
                                        @else
                                            class="transition hover:bg-slate-50"
                                        @endif>
                                        @if(auth()->user()->current_company_id)
                                            <td class="w-10">
                                                <input type="checkbox" wire:model.live="selectedInvoiceIds" value="{{ $inv->id }}"
                                                       onclick="event.stopPropagation()"
                                                       class="rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                                            </td>
                                        @endif
                                        <td class="font-mono text-sm">
                                            @if($inv->pdf_path)
                                                <button type="button"
                                                        wire:click.stop="selectPreview({{ $inv->id }})"
                                                        x-on:click="$wire.set('layout', 'split')"
                                                        class="text-brand-700 underline decoration-brand-200 hover:text-brand-900 hover:decoration-brand-400"
                                                        title="{{ __('Edit') }}">
                                                    {{ \Illuminate\Support\Str::limit($inv->invoice_number, 24) }}
                                                </button>
                                            @else
                                                {{ \Illuminate\Support\Str::limit($inv->invoice_number, 24) }}
                                            @endif
                                        </td>
                                        <td class="!whitespace-normal text-sm">{{ \Illuminate\Support\Str::limit($inv->supplier_name ?? '—', 42) }}</td>
                                        <td class="text-sm">{{ $inv->invoice_direction?->label() ?? '—' }}</td>
                                        <td>{{ $inv->issued_at->format('Y-m-d') }}</td>
                                        <td class="text-sm @if($inv->due_at && $inv->payment_status !== 'paid' && $inv->due_at->isPast()) text-amber-800 font-medium @endif">
                                            {{ $inv->due_at?->format('Y-m-d') ?? '—' }}
                                        </td>
                                        <td>{{ $inv->amount !== null ? number_format((float)$inv->amount, 2, ',', '.') : '—' }}</td>
                                        <td>{{ $inv->currency_code }}</td>
                                        <td class="text-sm">
                                            @if($inv->base_amount !== null && $inv->base_currency_code)
                                                <div>{{ number_format((float)$inv->base_amount, 2, ',', '.') }} {{ $inv->base_currency_code }}</div>
                                                @if($inv->fx_rate_date)
                                                    <div class="text-xs text-slate-500">
                                                        {{ __('Rate date: :date', ['date' => $inv->fx_rate_date->format('Y-m-d')]) }}
                                                    </div>
                                                @endif
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>
                                            @if($inv->payment_status === 'paid')
                                                <button type="button" wire:click.stop="markInvoiceUnpaid({{ $inv->id }})" title="{{ __('Mark as unpaid') }}"
                                                        class="inline-flex cursor-pointer rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800 transition hover:bg-emerald-100">
                                                    {{ __('Paid') }}
                                                    @if($inv->paid_at)
                                                        <span class="ml-1 text-emerald-600">{{ $inv->paid_at->format('d.m.') }}</span>
                                                    @endif
                                                </button>
                                            @else
                                                <button type="button" wire:click.stop="markInvoicePaid({{ $inv->id }})" title="{{ __('Mark as paid') }}"
                                                        class="inline-flex cursor-pointer rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800">
                                                    {{ __('Unpaid') }}
                                                </button>
                                            @endif
                                        </td>
                                        <td class="flex flex-wrap items-center gap-1">
                                            @if($inv->pdf_path)
                                                <a href="{{ route('invoices.pdf', $inv) }}" target="_blank" title="{{ __('Open PDF') }}"
                                                   class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" onclick="event.stopPropagation()">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                                </a>
                                            @endif
                                            @if($layout === 'list')
                                                <button type="button" wire:click.stop="startEditing({{ $inv->id }})" title="{{ __('Edit') }}"
                                                        class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                                </button>
                                            @elseif($layout !== 'split')
                                                <button type="button" wire:click.stop="selectPreview({{ $inv->id }})" title="{{ __('Edit') }}"
                                                        class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                                                        x-on:click="$wire.set('layout', 'split')">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="{{ auth()->user()->current_company_id ? '11' : '10' }}" class="!whitespace-normal text-slate-500">{{ __('No invoices yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="border-t border-slate-200 bg-slate-50/50 px-6 py-4">{{ $invoices->links() }}</div>
                </div>
            </div>

            @if($layout === 'split')
                <div class="ui-card sticky top-4 mt-6 min-h-[32rem] p-4 lg:mt-0">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">{{ __('Preview') }}</h3>
                    @if($previewInvoice)
                        {{-- Editable fields --}}
                        <div class="mb-4 grid gap-3">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <x-input-label :value="__('Supplier')" class="text-xs" />
                                    <x-text-input wire:model.defer="edit_supplier_name" class="mt-0.5 block w-full text-sm" />
                                </div>
                                <div>
                                    <x-input-label :value="__('Number')" class="text-xs" />
                                    <x-text-input wire:model.defer="edit_invoice_number" class="mt-0.5 block w-full text-sm" />
                                    <x-input-error :messages="$errors->get('edit_invoice_number')" class="mt-1" />
                                </div>
                            </div>
                            <div class="grid grid-cols-3 gap-3">
                                <div>
                                    <x-input-label :value="__('Date')" class="text-xs" />
                                    <x-text-input wire:model.defer="edit_issued_at" type="date" class="mt-0.5 block w-full text-sm" />
                                </div>
                                <div>
                                    <x-input-label :value="__('Due')" class="text-xs" />
                                    <x-text-input wire:model.defer="edit_due_at" type="date" class="mt-0.5 block w-full text-sm" />
                                </div>
                                <div>
                                    <x-input-label :value="__('Direction')" class="text-xs" />
                                    <select wire:model.defer="edit_invoice_direction" class="ui-input mt-0.5 block w-full text-sm">
                                        @foreach(\App\Enums\InvoiceDirection::cases() as $dir)
                                            <option value="{{ $dir->value }}">{{ $dir->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="grid grid-cols-3 gap-3">
                                <div>
                                    <x-input-label :value="__('Amount')" class="text-xs" />
                                    <x-text-input wire:model.defer="edit_amount" class="mt-0.5 block w-full text-sm" placeholder="0,00" />
                                </div>
                                <div>
                                    <x-input-label :value="__('Currency')" class="text-xs" />
                                    <x-text-input wire:model.defer="edit_currency_code" maxlength="3" class="mt-0.5 block w-full text-sm uppercase" />
                                </div>
                                <div>
                                    <x-input-label :value="__('Payment')" class="text-xs" />
                                    <select wire:model.defer="edit_payment_status" class="ui-input mt-0.5 block w-full text-sm">
                                        <option value="unpaid">{{ __('Unpaid') }}</option>
                                        <option value="paid">{{ __('Paid') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="saveEditing"
                                        wire:loading.attr="disabled"
                                        class="inline-flex items-center rounded-lg bg-brand-600 px-3 py-1.5 text-sm font-medium text-white shadow-sm transition hover:bg-brand-700 disabled:opacity-50">
                                    <span wire:loading.remove wire:target="saveEditing">{{ __('Save') }}</span>
                                    <span wire:loading wire:target="saveEditing">{{ __('Saving…') }}</span>
                                </button>
                                <button type="button" wire:click="deleteInvoice({{ $previewInvoice->id }})"
                                        wire:confirm="{{ __('Really delete this invoice?') }}"
                                        wire:loading.attr="disabled"
                                        class="inline-flex items-center rounded-lg border border-red-300 bg-white px-3 py-1.5 text-sm font-medium text-red-700 shadow-sm transition hover:bg-red-50 disabled:opacity-50">
                                    {{ __('Delete') }}
                                </button>
                            </div>
                        </div>

                        @if($previewInvoice->pdf_path)
                            <div class="mb-3 flex flex-wrap items-end gap-3 text-xs">
                                <div>
                                    <span class="block text-slate-500">{{ __('PDF page') }}</span>
                                    <input type="number" wire:model.live="preview_pdf_page" min="1" max="999"
                                           class="ui-input mt-0.5 w-20 py-1 text-sm" />
                                </div>
                                <div>
                                    <span class="block text-slate-500">{{ __('Zoom') }}</span>
                                    <select wire:model.live="preview_pdf_zoom" class="ui-input mt-0.5 py-1 text-sm">
                                        <option value="75">75%</option>
                                        <option value="100">100%</option>
                                        <option value="125">125%</option>
                                        <option value="150">150%</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3 flex flex-wrap items-center gap-3">
                                <button type="button" wire:click="runOcrOnPreview"
                                        wire:loading.attr="disabled"
                                        @if($ocr_poll_token) disabled @endif
                                        class="inline-flex items-center rounded-lg bg-violet-600 px-3 py-1.5 text-sm font-medium text-white shadow-sm transition hover:bg-violet-700 disabled:opacity-50">
                                    <svg class="mr-1.5 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    @if($ocr_poll_token)
                                        <span>{{ __('Waiting for OCR…') }}</span>
                                    @else
                                        <span wire:loading.remove wire:target="runOcrOnPreview">{{ __('Extract text / OCR') }}</span>
                                        <span wire:loading wire:target="runOcrOnPreview">{{ __('Running OCR…') }}</span>
                                    @endif
                                </button>
                                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" wire:model.live="ocr_first_page_only" class="rounded border-slate-300 text-violet-600 focus:ring-violet-500" />
                                    <span>{{ __('OCR first page only') }}</span>
                                </label>
                                <span class="text-xs text-slate-500">{{ __('Text layer + Tesseract OCR fallback') }}</span>
                            </div>
                            @error('ocr')
                                <p class="mb-2 rounded-lg bg-red-50 p-2 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                            @if($showOcrResult && $ocrText !== '')
                                <details class="mb-3">
                                    <summary class="cursor-pointer text-xs font-medium text-violet-700 hover:underline">{{ __('Extracted text') }}</summary>
                                    <pre class="mt-1 max-h-40 overflow-auto rounded-lg border border-slate-200 bg-slate-50 p-3 font-mono text-xs text-slate-700">{{ $ocrText }}</pre>
                                </details>
                            @endif
                            <div class="overflow-auto rounded-lg border border-slate-200 bg-slate-100/50" style="zoom: {{ $preview_pdf_zoom }}%;">
                                <iframe title="{{ __('Invoice PDF') }}"
                                        wire:key="inv-pdf-{{ $previewInvoice->id }}-p{{ $preview_pdf_page }}-z{{ $preview_pdf_zoom }}"
                                        class="h-[60vh] w-full bg-white"
                                        src="{{ route('invoices.pdf', $previewInvoice) }}#page={{ max(1, (int) $preview_pdf_page) }}"></iframe>
                            </div>

                            <div class="mt-4 border-t border-slate-200 pt-4">
                                <h4 class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Split PDF into invoices') }}</h4>
                                @if(! $pdfQpdfAvailable)
                                    <p class="mb-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">{{ __('Install qpdf on the server to split PDFs (e.g. brew install qpdf).') }}</p>
                                @endif
                                <label class="block text-xs font-medium text-slate-600">{{ __('Page ranges (comma-separated)') }}</label>
                                <textarea wire:model="pdf_split_ranges" rows="2" placeholder="{{ __('e.g. 1, 2-3, 5-7') }}"
                                          class="ui-input mt-1 block w-full font-mono text-sm" @if(! $pdfQpdfAvailable) disabled @endif></textarea>
                                <p class="mt-1 text-xs text-slate-500">{{ __('Each range becomes a new invoice with a derived invoice number.') }}</p>
                                <button type="button" wire:click="splitPreviewPdfIntoNewInvoices"
                                        wire:loading.attr="disabled"
                                        @if(! $pdfQpdfAvailable) disabled @endif
                                        class="mt-3 inline-flex items-center rounded-lg bg-slate-800 px-3 py-1.5 text-sm font-medium text-white shadow-sm transition hover:bg-slate-900 disabled:opacity-50">
                                    <span wire:loading.remove wire:target="splitPreviewPdfIntoNewInvoices">{{ __('Create invoices from ranges') }}</span>
                                    <span wire:loading wire:target="splitPreviewPdfIntoNewInvoices">{{ __('Working…') }}</span>
                                </button>
                                @error('pdf_split')
                                    <p class="mt-2 rounded-lg bg-red-50 p-2 text-sm text-red-700">{{ $message }}</p>
                                @enderror
                            </div>
                        @else
                            <p class="rounded-lg border border-dashed border-slate-200 bg-slate-50 p-6 text-center text-sm text-slate-600">
                                {{ __('No PDF stored for this invoice.') }}
                            </p>
                        @endif
                    @else
                        <p class="rounded-lg border border-dashed border-slate-200 bg-slate-50 p-8 text-center text-sm text-slate-500">
                            {{ __('Select a row to preview the PDF.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if($showComposer)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-4 sm:items-center" role="dialog" aria-modal="true">
            <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-start justify-between gap-4">
                    <h3 class="text-lg font-semibold text-slate-900">{{ __('New invoice') }}</h3>
                    <button type="button" wire:click="closeComposer" class="text-slate-400 hover:text-slate-600">{{ __('Close') }}</button>
                </div>
                <p class="mb-4 text-sm text-slate-600">{{ __('Enter data manually, or attach a PDF and use text extraction / pasted OCR — then adjust all fields before saving.') }}</p>

                <div class="grid gap-4">
                    <div>
                        <x-input-label for="composer_pdf" :value="__('PDF (optional)')" />
                        <input wire:model="composer_pdf" id="composer_pdf" type="file" accept=".pdf" class="mt-1 block w-full text-sm" />
                        <x-input-error :messages="$errors->get('composer_pdf')" class="mt-1" />
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" wire:click="suggestFromPdf"
                                wire:loading.attr="disabled"
                                class="rounded-lg bg-violet-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-violet-700 disabled:opacity-50">
                            <span wire:loading.remove wire:target="suggestFromPdf">{{ __('Suggest fields from PDF text') }}</span>
                            <span wire:loading wire:target="suggestFromPdf">{{ __('Analyzing…') }}</span>
                        </button>
                    </div>
                    <div>
                        <x-input-label for="composer_pasted_text" :value="__('OCR / raw text (optional)')" />
                        <textarea wire:model="composer_pasted_text" id="composer_pasted_text" rows="4"
                                  class="ui-input mt-1 block w-full font-mono text-xs"
                                  placeholder="{{ __('Paste text from an external OCR tool…') }}"></textarea>
                        <x-input-error :messages="$errors->get('composer_pasted_text')" class="mt-1" />
                        <button type="button" wire:click="suggestFromPastedText"
                                class="mt-2 rounded-lg border border-violet-300 bg-violet-50 px-3 py-1.5 text-sm font-medium text-violet-800 hover:bg-violet-100">
                            {{ __('Suggest fields from pasted text') }}
                        </button>
                    </div>

                    <div>
                        <x-input-label for="composer_supplier_name" :value="__('Supplier')" />
                        <x-text-input wire:model="composer_supplier_name" id="composer_supplier_name" class="mt-1 block w-full" />
                    </div>
                    <div>
                        <x-input-label for="composer_invoice_number" :value="__('Invoice number')" />
                        <x-text-input wire:model="composer_invoice_number" id="composer_invoice_number" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('composer_invoice_number')" class="mt-1" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="composer_issued_at" :value="__('Issue date')" />
                            <x-text-input wire:model="composer_issued_at" id="composer_issued_at" type="date" class="mt-1 block w-full" />
                        </div>
                        <div>
                            <x-input-label for="composer_due_at" :value="__('Due date')" />
                            <x-text-input wire:model="composer_due_at" id="composer_due_at" type="date" class="mt-1 block w-full" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="composer_amount" :value="__('Amount')" />
                            <x-text-input wire:model="composer_amount" id="composer_amount" class="mt-1 block w-full" placeholder="0,00" />
                        </div>
                        <div>
                            <x-input-label for="composer_currency_code" :value="__('Currency')" />
                            <x-text-input wire:model="composer_currency_code" id="composer_currency_code" maxlength="3" class="mt-1 block w-full uppercase" />
                        </div>
                    </div>
                    <div>
                        <x-input-label for="composer_invoice_direction" :value="__('Direction')" />
                        <select wire:model="composer_invoice_direction" id="composer_invoice_direction" class="ui-input mt-1 block w-full">
                            @foreach(\App\Enums\InvoiceDirection::cases() as $dir)
                                <option value="{{ $dir->value }}">{{ $dir->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="closeComposer" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            {{ __('Cancel') }}
                        </button>
                        <button type="button" wire:click="saveManual"
                                wire:loading.attr="disabled"
                                class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700 disabled:opacity-50">
                            <span wire:loading.remove wire:target="saveManual">{{ __('Save') }}</span>
                            <span wire:loading wire:target="saveManual">{{ __('Saving…') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
