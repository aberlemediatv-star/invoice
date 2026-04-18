<div class="py-12">
    <div class="mx-auto max-w-5xl space-y-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="ui-alert-success">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="ui-alert-error">
                {{ session('error') }}
                @if(str_contains(session('error'), __('Admin: API keys')))
                    — <a href="{{ route('admin.integration-api-keys') }}" class="font-medium underline">{{ __('Go to settings') }}</a>
                @endif
            </div>
        @endif

        @if(!auth()->user()->current_company_id)
            <div class="ui-alert-warn">
                {{ __('Select a company under Companies before connecting cloud storage.') }}
            </div>
        @else
            <div class="ui-card space-y-4 p-6">
                <h3 class="text-lg font-semibold text-slate-900">{{ __('Connect cloud storage') }}</h3>
                <p class="text-sm text-slate-600">
                    {{ __('Connect with OAuth: import scans PDF/XML from your drive; export uploads invoice files into a folder named') }}
                    <span class="font-medium text-slate-800">{{ config('cloud_import.export_folder_name') }}</span>.
                    {{ __('After changing scopes, disconnect and connect again.') }}
                </p>
                <div class="flex flex-wrap gap-2">
                    @foreach($providers as $key => $info)
                        @if($info['configured'])
                            <a href="{{ route('cloud-import.redirect', ['provider' => $key]) }}"
                               class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-ui transition hover:bg-slate-50">
                                {{ $info['label'] }}
                            </a>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-2 text-sm text-slate-400" title="{{ __('Not configured') }}">
                                {{ $info['label'] }}
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                            </span>
                        @endif
                    @endforeach
                </div>

                @php
                    $anyUnconfigured = collect($providers)->contains(fn ($p) => ! $p['configured']);
                @endphp
                @if($anyUnconfigured)
                    <p class="text-sm text-amber-800">
                        {{ __('Greyed-out providers need API credentials.') }}
                        @if($isAdmin)
                            <a href="{{ route('admin.integration-api-keys') }}" class="font-medium underline decoration-amber-400 hover:text-amber-900">{{ __('Admin: API keys') }}</a>
                        @else
                            {{ __('Ask an administrator to enter them under Admin: API keys.') }}
                        @endif
                    </p>
                @endif
            </div>

            <div class="ui-table-shell">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th>{{ __('Provider') }}</th>
                            <th>{{ __('Root') }}</th>
                            <th>{{ __('Last sync') }}</th>
                            <th>{{ __('Last export') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($connections as $c)
                            <tr>
                                <td class="font-medium text-slate-900">{{ $c->provider }}</td>
                                <td class="!whitespace-normal text-slate-600">{{ $c->root_folder_name ?? '—' }}</td>
                                <td>{{ $c->last_sync_at?->diffForHumans() ?? '—' }}</td>
                                <td>{{ $c->last_export_at?->diffForHumans() ?? '—' }}</td>
                                <td class="!whitespace-normal text-right align-top">
                                    <div class="flex flex-col items-end gap-3">
                                        <form action="{{ route('cloud-import.sync', $c) }}" method="post" class="inline">
                                            @csrf
                                            <button type="submit" class="font-medium text-brand-600 hover:underline">{{ __('Import now') }}</button>
                                        </form>
                                        <form action="{{ route('cloud-import.export', $c) }}" method="post" class="flex flex-wrap items-center justify-end gap-2">
                                            @csrf
                                            <input type="date" name="from" class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500" title="{{ __('From') }}" />
                                            <input type="date" name="to" class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500" title="{{ __('To') }}" />
                                            <button type="submit" class="font-medium text-emerald-700 hover:underline">{{ __('Export to cloud') }}</button>
                                        </form>
                                        <form action="{{ route('cloud-import.destroy', $c) }}" method="post" class="inline" onsubmit="return confirm('{{ __('Remove this connection?') }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-medium text-red-600 hover:underline">{{ __('Disconnect') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="!whitespace-normal text-slate-500">{{ __('No cloud connections yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
