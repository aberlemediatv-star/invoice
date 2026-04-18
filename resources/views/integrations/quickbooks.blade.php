<x-app-layout>
    <x-slot name="header">
        <div class="space-y-2">
            <a href="{{ route('integrations.index') }}" wire:navigate class="text-sm font-medium text-brand-700 hover:text-brand-900 hover:underline">{{ __('Back to integrations') }}</a>
            <div class="flex items-center gap-3">
                <x-integration-card-logo icon="quickbooks" :alt="__('QuickBooks Online')" size="lg" />
                <h2 class="ui-page-title">{{ __('QuickBooks Online') }}</h2>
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
                    @if(str_contains(session('error'), __('Admin: API keys')))
                        — <a href="{{ route('admin.integration-api-keys') }}" class="font-medium underline decoration-red-400 hover:text-red-900">{{ __('Go to settings') }}</a>
                    @endif
                </div>
            @endif

            {{-- API credentials --}}
            @if($isAdmin)
                <div class="ui-card space-y-4 p-6">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('API credentials') }}</h3>
                    <p class="text-sm text-slate-600">
                        {{ __('Enter the OAuth credentials from your Intuit Developer app. These are stored encrypted and override .env values.') }}
                    </p>

                    <form method="POST" action="{{ route('integrations.quickbooks.settings') }}" class="space-y-4">
                        @csrf
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <x-input-label for="qb_client_id" :value="__('Client ID')" />
                                <x-text-input id="qb_client_id" name="qb_client_id" class="mt-1 block w-full"
                                              :value="old('qb_client_id', $qbClientId)" autocomplete="off" />
                                <x-input-error :messages="$errors->get('qb_client_id')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="qb_client_secret" :value="__('Client Secret')" />
                                <x-text-input id="qb_client_secret" name="qb_client_secret" type="password" class="mt-1 block w-full"
                                              :value="old('qb_client_secret', $qbClientSecret)" autocomplete="off"
                                              placeholder="{{ $qbClientSecret ? __('Leave unchanged or clear to remove') : '' }}" />
                                <x-input-error :messages="$errors->get('qb_client_secret')" class="mt-1" />
                            </div>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <x-input-label for="qb_redirect_uri" :value="__('Redirect URI')" />
                                <x-text-input id="qb_redirect_uri" name="qb_redirect_uri" class="mt-1 block w-full font-mono text-sm"
                                              :value="old('qb_redirect_uri', $qbRedirectUri)" autocomplete="off"
                                              placeholder="{{ url('/integrations/quickbooks/callback') }}" />
                                <p class="mt-1 text-xs text-slate-500">{{ __('Must match the redirect URI in your Intuit app exactly.') }}</p>
                                <x-input-error :messages="$errors->get('qb_redirect_uri')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="qb_environment" :value="__('Environment')" />
                                <select id="qb_environment" name="qb_environment" class="ui-input mt-1 block w-full">
                                    <option value="sandbox" @selected(old('qb_environment', $qbEnvironment) === 'sandbox')>Sandbox</option>
                                    <option value="production" @selected(old('qb_environment', $qbEnvironment) === 'production')>Production</option>
                                </select>
                                <x-input-error :messages="$errors->get('qb_environment')" class="mt-1" />
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit"
                                    class="inline-flex items-center rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white shadow-ui transition hover:bg-brand-700">
                                {{ __('Save credentials') }}
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Connection card --}}
            <div class="ui-card space-y-4 p-6">
                <h3 class="text-base font-semibold text-slate-900">{{ __('Connection') }}</h3>
                <p class="text-sm text-slate-600">
                    {{ __('Connect QuickBooks Online to push invoices as Bills or Invoices via the Intuit cloud API.') }}
                </p>
                <p class="text-sm text-slate-600">
                    {{ __('For QuickBooks Desktop (local installation), use the “QuickBooks Desktop CSV” export on the invoice list — there is no OAuth API for Desktop like Online.') }}
                    <a href="{{ route('invoices.index') }}" wire:navigate class="font-medium text-brand-700 underline decoration-brand-300 hover:text-brand-900">{{ __('Open invoices') }}</a>
                </p>

                @if($connectConfigured)
                    @if($connection)
                        <div class="flex flex-wrap items-center gap-4">
                            <div class="space-y-1 text-sm text-slate-700">
                                <p>
                                    <span class="font-medium text-slate-500">{{ __('Realm') }}:</span>
                                    {{ $connection->realm_id }}
                                </p>
                                <p>
                                    <span class="font-medium text-slate-500">{{ __('Token expires') }}:</span>
                                    @if($connection->token_expires_at)
                                        <span @class(['text-red-700 font-medium' => $connection->token_expires_at->isPast()])>
                                            {{ $connection->token_expires_at->format('Y-m-d H:i') }}
                                            @if($connection->token_expires_at->isPast())
                                                ({{ __('expired') }})
                                            @endif
                                        </span>
                                    @else
                                        —
                                    @endif
                                </p>
                                @if($connection->metadata['connected_at'] ?? null)
                                    <p>
                                        <span class="font-medium text-slate-500">{{ __('Connected at') }}:</span>
                                        {{ \Carbon\Carbon::parse($connection->metadata['connected_at'])->format('Y-m-d H:i') }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2 pt-2">
                            <a href="{{ route('integrations.quickbooks.connect') }}"
                               class="inline-flex items-center rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white shadow-ui transition hover:bg-slate-700">
                                {{ __('Reconnect') }}
                            </a>
                            <form method="POST" action="{{ route('integrations.quickbooks.disconnect') }}" class="inline">
                                @csrf
                                <button type="submit"
                                        onclick="return confirm('{{ __('Really disconnect QuickBooks?') }}')"
                                        class="inline-flex items-center rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 shadow-ui transition hover:bg-red-50">
                                    {{ __('Disconnect') }}
                                </button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('integrations.quickbooks.connect') }}"
                           class="inline-flex items-center rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white shadow-ui transition hover:bg-slate-700">
                            {{ __('Connect Intuit') }}
                        </a>
                    @endif
                @else
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                        @if($isAdmin)
                            <p class="text-sm text-amber-900">{{ __('Enter Client ID and Client Secret above, then save.') }}</p>
                            <p class="mt-1 text-xs text-amber-700">{{ __('Create an app at developer.intuit.com and add the redirect URI shown in .env.example.') }}</p>
                        @else
                            <p class="text-sm text-amber-900">
                                {{ __('QuickBooks is not configured yet.') }}
                                {{ __('Ask an administrator to enter the credentials under') }}
                                <a href="{{ route('admin.integration-api-keys') }}" class="font-medium underline decoration-amber-400 hover:text-amber-900">{{ __('Admin: API keys') }}</a>.
                            </p>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Push invoices --}}
            @if($connection && $recentInvoices->isNotEmpty())
                <div class="ui-card space-y-4 p-6">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('Push invoices to QuickBooks') }}</h3>
                    <p class="text-sm text-slate-600">
                        {{ __('Incoming invoices become Bills; outgoing invoices become QBO Invoices.') }}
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
                                    <th>{{ __('QBO status') }}</th>
                                    <th class="w-28"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach($recentInvoices as $inv)
                                    @php
                                        $qbId = $inv->metadata['qb_bill_id'] ?? null;
                                        $qbSyncedAt = $inv->metadata['qb_synced_at'] ?? null;
                                    @endphp
                                    <tr>
                                        <td class="font-mono text-sm">{{ \Illuminate\Support\Str::limit($inv->invoice_number, 24) }}</td>
                                        <td class="text-sm">{{ \Illuminate\Support\Str::limit($inv->supplier_name ?? '—', 32) }}</td>
                                        <td class="text-sm">{{ $inv->invoice_direction?->label() ?? '—' }}</td>
                                        <td class="text-sm">{{ $inv->issued_at->format('Y-m-d') }}</td>
                                        <td class="text-sm tabular-nums">
                                            {{ $inv->amount !== null ? number_format((float) $inv->amount, 2, ',', '.') : '—' }}
                                            {{ $inv->currency_code }}
                                        </td>
                                        <td class="text-sm">
                                            @if($qbId)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">
                                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                                    ID {{ $qbId }}
                                                </span>
                                                @if($qbSyncedAt)
                                                    <span class="ml-1 text-xs text-slate-500">{{ \Carbon\Carbon::parse($qbSyncedAt)->format('d.m. H:i') }}</span>
                                                @endif
                                            @else
                                                <span class="text-xs text-slate-400">{{ __('Not synced') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if(! $qbId)
                                                <form method="POST" action="{{ route('integrations.quickbooks.push', $inv) }}" class="inline">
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
