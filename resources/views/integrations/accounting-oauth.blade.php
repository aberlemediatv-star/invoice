@php
    $metaKey = $driver->invoiceMetadataPushedKey();
    $callbackUrl = url('/integrations/accounting/'.$provider->value.'/callback');
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="space-y-2">
            <a href="{{ route('integrations.index') }}" wire:navigate class="text-sm font-medium text-brand-700 hover:text-brand-900 hover:underline">{{ __('Back to integrations') }}</a>
            <div class="flex items-center gap-3">
                <x-integration-card-logo :icon="$provider->value" :alt="$provider->label()" size="lg" />
                <h2 class="ui-page-title">{{ $provider->label() }}</h2>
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

            @if($isAdmin)
                <div class="ui-card space-y-4 p-6">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('OAuth app credentials') }}</h3>
                    <p class="text-sm text-slate-600">
                        {{ __('Register a developer app with :platform and set the redirect URI exactly to:', ['platform' => $provider->label()]) }}
                        <span class="mt-1 block font-mono text-xs text-slate-800">{{ $callbackUrl }}</span>
                    </p>

                    <form method="POST" action="{{ route('integrations.accounting.settings', ['provider' => $provider->value]) }}" class="space-y-4">
                        @csrf
                        @foreach($settingsFields as $row)
                            @php
                                $inputType = str_contains($row['config_key'], 'secret') ? 'password' : 'text';
                                $inputClass = 'mt-1 block w-full'.(str_contains($row['config_key'], 'redirect') ? ' font-mono text-sm' : '');
                                $ph = str_contains($row['config_key'], 'secret') && $hasClientSecret ? $secretPlaceholder : '';
                                $defVal = $stored[$row['config_key']] ?? config($row['config_key']) ?? '';
                            @endphp
                            <div>
                                <x-input-label :for="$row['field']" :value="$row['label']" />
                                <x-text-input :id="$row['field']" :name="$row['field']" :type="$inputType"
                                              class="{{ $inputClass }}"
                                              :value="old($row['field'], $defVal)"
                                              autocomplete="off"
                                              placeholder="{{ $ph }}" />
                                <x-input-error :messages="$errors->get($row['field'])" class="mt-1" />
                            </div>
                        @endforeach
                        <div class="flex justify-end">
                            <button type="submit"
                                    class="inline-flex items-center rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white shadow-ui transition hover:bg-brand-700">
                                {{ __('Save credentials') }}
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div class="ui-card space-y-2 p-6">
                    <p class="text-sm text-slate-600">{{ __('Only administrators can change OAuth app credentials.') }}</p>
                </div>
            @endif

            <div class="ui-card space-y-4 p-6">
                <h3 class="text-base font-semibold text-slate-900">{{ __('Connection') }}</h3>
                <p class="text-sm text-slate-600">
                    {{ __('OAuth 2.0 connection to push invoices from this workspace into your :platform organisation.', ['platform' => $provider->label()]) }}
                </p>

                @if($driver->appConfigured())
                    @if($connection)
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('integrations.accounting.connect', ['provider' => $provider->value]) }}"
                               class="inline-flex items-center rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white shadow-ui transition hover:bg-slate-700">
                                {{ __('Reconnect') }}
                            </a>
                            <form method="POST" action="{{ route('integrations.accounting.disconnect', ['provider' => $provider->value]) }}" class="inline">
                                @csrf
                                <button type="submit"
                                        onclick="return confirm('{{ __('Really disconnect :platform?', ['platform' => $provider->label()]) }}')"
                                        class="inline-flex items-center rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 shadow-ui transition hover:bg-red-50">
                                    {{ __('Disconnect') }}
                                </button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('integrations.accounting.connect', ['provider' => $provider->value]) }}"
                           class="inline-flex items-center rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white shadow-ui transition hover:bg-slate-700">
                            {{ __('Connect') }} {{ $provider->label() }}
                        </a>
                    @endif
                @else
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        @if($isAdmin)
                            {{ __('Save OAuth credentials above, then connect.') }}
                        @else
                            <p>
                                {{ __(':platform is not configured yet. Ask an administrator to save OAuth credentials under', ['platform' => $provider->label()]) }}
                                <a href="{{ route('admin.integration-api-keys') }}" class="font-medium underline" wire:navigate>{{ __('Server & OAuth credentials') }}</a>.
                            </p>
                        @endif
                    </div>
                @endif
            </div>

            @if($connection && $recentInvoices->isNotEmpty())
                <div class="ui-card space-y-4 p-6">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('Push invoices') }}</h3>
                    <p class="text-sm text-slate-600">{{ __('Recent invoices for the current company. Amounts are pushed as a single line (no tax split).') }}</p>

                    <div class="ui-table-shell overflow-x-auto">
                        <table class="ui-table">
                            <thead>
                                <tr>
                                    <th>{{ __('Number') }}</th>
                                    <th>{{ __('Supplier') }}</th>
                                    <th>{{ __('Direction') }}</th>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Amount') }}</th>
                                    <th>{{ __('Sync') }}</th>
                                    <th class="w-28"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach($recentInvoices as $inv)
                                    @php
                                        $rid = $inv->metadata[$metaKey] ?? null;
                                        $synced = $inv->metadata[$metaKey.'_synced_at'] ?? null;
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
                                            @if($rid)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">ID {{ $rid }}</span>
                                                @if($synced)
                                                    <span class="ml-1 text-xs text-slate-500">{{ \Carbon\Carbon::parse($synced)->format('d.m. H:i') }}</span>
                                                @endif
                                            @else
                                                <span class="text-xs text-slate-400">{{ __('Not synced') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if(! $rid)
                                                <form method="POST" action="{{ route('integrations.accounting.push', ['provider' => $provider->value, 'invoice' => $inv]) }}" class="inline">
                                                    @csrf
                                                    <button type="submit"
                                                            class="inline-flex items-center rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-medium text-white shadow-sm transition hover:bg-brand-700">
                                                        {{ __('Push') }}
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
