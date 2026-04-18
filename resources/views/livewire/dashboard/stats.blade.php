<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-end gap-4">
        <div>
            <x-input-label for="year" :value="__('Year')" />
            <x-text-input wire:model.live.debounce.500ms="year" id="year" type="number" min="2000" max="2100" class="mt-1 block w-36" />
        </div>
    </div>

    @if (! auth()->user()->current_company_id)
        <div class="ui-alert-warn">
            {{ __('Select a company first (Companies).') }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="ui-card overflow-hidden">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-6 py-4">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white text-brand-600 shadow-sm ring-1 ring-slate-200/80">
                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                    </svg>
                </span>
                <h3 class="text-base font-semibold text-slate-900">{{ __('Spending by month') }}</h3>
            </div>
            <ul class="divide-y divide-slate-100 px-6 py-2">
                @forelse($monthly as $row)
                    <li class="flex items-center justify-between gap-4 py-3 text-sm">
                        <span class="text-slate-600">{{ $row['month'] }}</span>
                        <span class="tabular-nums text-slate-900">{{ number_format($row['total'], 2) }} <span class="text-slate-400">({{ $row['count'] }})</span></span>
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-slate-500">{{ __('No data for this year.') }}</li>
                @endforelse
            </ul>
        </div>

        <div class="ui-card overflow-hidden">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-6 py-4">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white text-violet-600 shadow-sm ring-1 ring-slate-200/80">
                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                </span>
                <h3 class="text-base font-semibold text-slate-900">{{ __('Top suppliers') }}</h3>
            </div>
            <ul class="divide-y divide-slate-100 px-6 py-2">
                @forelse($topSuppliers as $row)
                    <li class="flex items-center justify-between gap-4 py-3 text-sm">
                        <span class="max-w-[65%] truncate text-slate-800" title="{{ $row['supplier'] }}">{{ $row['supplier'] }}</span>
                        <span class="tabular-nums text-slate-900">{{ number_format($row['total'], 2) }}</span>
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-slate-500">{{ __('No supplier data yet.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
