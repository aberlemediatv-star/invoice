<x-app-layout>
    <x-slot name="header">
        <div class="space-y-2">
            <a href="{{ route('integrations.index') }}" wire:navigate class="text-sm font-medium text-brand-700 hover:text-brand-900 hover:underline">{{ __('Back to integrations') }}</a>
            <div class="flex items-center gap-3">
                <x-integration-card-logo icon="buchhaltungsbutler" :alt="__('BuchhaltungsButler')" size="lg" />
                <h2 class="ui-page-title">{{ __('BuchhaltungsButler') }}</h2>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-4xl space-y-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="ui-alert-success">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            @if($migrationRequired ?? false)
                <div class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                    <p class="font-medium">{{ __('BuchhaltungsButler database migration required.') }}</p>
                    <p class="mt-2 font-mono text-xs text-amber-900/90">php artisan migrate</p>
                    <p class="mt-2 text-amber-900/90">{{ __('Run this command in the project root on the server, then reload this page.') }}</p>
                </div>
            @endif

            @if($isAdmin && !($migrationRequired ?? false))
                <div class="ui-card space-y-4 p-6">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('API credentials') }}</h3>
                    <p class="text-sm text-slate-600">
                        {{ __('Enter the API Client, API Secret, and customer API Key from BuchhaltungsButler (Einstellungen → Schnittstellen und API-Zugang). Values are stored encrypted.') }}
                    </p>
                    <p class="text-xs text-slate-500">
                        {{ __('Official API reference:') }}
                        <a href="https://app.buchhaltungsbutler.de/docs/api/v1" class="font-medium text-brand-700 underline decoration-brand-300 hover:text-brand-900" target="_blank" rel="noopener noreferrer">app.buchhaltungsbutler.de/docs/api/v1</a>
                    </p>

                    <form method="POST" action="{{ route('integrations.buchhaltungsbutler.save') }}" class="space-y-4">
                        @csrf
                        <div>
                            <x-input-label for="bb_api_client" :value="__('API Client')" />
                            <x-text-input id="bb_api_client" name="bb_api_client" class="mt-1 block w-full font-mono text-sm"
                                          :value="old('bb_api_client')" autocomplete="off" required />
                            <x-input-error :messages="$errors->get('bb_api_client')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="bb_api_secret" :value="__('API Secret')" />
                            <x-text-input id="bb_api_secret" name="bb_api_secret" type="password" class="mt-1 block w-full font-mono text-sm"
                                          :value="old('bb_api_secret')" autocomplete="off" required />
                            <x-input-error :messages="$errors->get('bb_api_secret')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="bb_api_key" :value="__('Customer API key')" />
                            <x-text-input id="bb_api_key" name="bb_api_key" type="password" class="mt-1 block w-full font-mono text-sm"
                                          :value="old('bb_api_key')" autocomplete="off" required />
                            <p class="mt-1 text-xs text-slate-500">{{ __('Identifies the BuchhaltungsButler company account (mandant).') }}</p>
                            <x-input-error :messages="$errors->get('bb_api_key')" class="mt-1" />
                        </div>
                        <div class="flex justify-end">
                            <button type="submit"
                                    class="inline-flex items-center rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white shadow-ui transition hover:bg-brand-700">
                                {{ __('Save credentials') }}
                            </button>
                        </div>
                    </form>
                </div>
            @elseif(! $isAdmin && !($migrationRequired ?? false))
                <div class="ui-card space-y-2 p-6">
                    <p class="text-sm text-slate-600">
                        {{ __('Only administrators can change BuchhaltungsButler API credentials.') }}
                    </p>
                </div>
            @endif

            <div class="ui-card space-y-4 p-6">
                <h3 class="text-base font-semibold text-slate-900">{{ __('Connection') }}</h3>
                <p class="text-sm text-slate-600">
                    {{ __('Upload invoice PDFs to BuchhaltungsButler as receipts (Eingangs-/Ausgangsbelege) via the official API.') }}
                </p>

                @if($migrationRequired ?? false)
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        {{ __('The integration is disabled until the database migration has been applied.') }}
                    </div>
                @elseif($connection)
                    <form method="POST" action="{{ route('integrations.buchhaltungsbutler.disconnect') }}" class="inline">
                        @csrf
                        <button type="submit"
                                onclick="return confirm('{{ __('Really disconnect BuchhaltungsButler?') }}')"
                                class="inline-flex items-center rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 shadow-ui transition hover:bg-red-50">
                            {{ __('Disconnect') }}
                        </button>
                    </form>
                @else
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        @if($isAdmin)
                            {{ __('Save API credentials above to enable uploads.') }}
                        @else
                            {{ __('BuchhaltungsButler is not connected yet. Ask an administrator to enter the API credentials.') }}
                        @endif
                    </div>
                @endif
            </div>

            @if($connection && $recentInvoices->isNotEmpty())
                <div class="ui-card space-y-4 p-6">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('Upload invoices to BuchhaltungsButler') }}</h3>
                    <p class="text-sm text-slate-600">
                        {{ __('Requires a stored PDF. Incoming invoices are uploaded as Eingangsrechnung; outgoing as Ausgangsrechnung.') }}
                    </p>

                    <div class="ui-table-shell overflow-x-auto">
                        <table class="ui-table">
                            <thead>
                                <tr>
                                    <th>{{ __('Number') }}</th>
                                    <th>{{ __('Supplier') }}</th>
                                    <th>{{ __('Direction') }}</th>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Amount') }}</th>
                                    <th>{{ __('Receipt ID') }}</th>
                                    <th class="w-28"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach($recentInvoices as $inv)
                                    @php
                                        $bbId = $inv->metadata['bb_id_by_customer'] ?? null;
                                        $bbSyncedAt = $inv->metadata['bb_synced_at'] ?? null;
                                    @endphp
                                    <tr>
                                        <td class="font-mono text-sm">{{ \Illuminate\Support\Str::limit($inv->invoice_number, 24) }}</td>
                                        <td class="text-sm">{{ \Illuminate\Support\Str::limit($inv->supplier_name ?? '—', 32) }}</td>
                                        <td class="text-sm">{{ $inv->invoice_direction?->label() ?? '—' }}</td>
                                        <td class="text-sm">{{ $inv->issued_at?->format('Y-m-d') ?? '—' }}</td>
                                        <td class="text-sm tabular-nums">
                                            {{ $inv->amount !== null ? number_format((float) $inv->amount, 2, ',', '.') : '—' }}
                                            {{ $inv->currency_code }}
                                        </td>
                                        <td class="text-sm">
                                            @if($bbId)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">
                                                    ID {{ $bbId }}
                                                </span>
                                                @if($bbSyncedAt)
                                                    <span class="ml-1 text-xs text-slate-500">{{ \Carbon\Carbon::parse($bbSyncedAt)->format('d.m. H:i') }}</span>
                                                @endif
                                            @else
                                                <span class="text-xs text-slate-400">{{ __('Not synced') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if(! $bbId)
                                                <form method="POST" action="{{ route('integrations.buchhaltungsbutler.push', $inv) }}" class="inline">
                                                    @csrf
                                                    <button type="submit"
                                                            class="inline-flex items-center rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-medium text-white shadow-sm transition hover:bg-brand-700">
                                                        {{ __('Upload') }}
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-xs text-slate-400">{{ __('Synced') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
