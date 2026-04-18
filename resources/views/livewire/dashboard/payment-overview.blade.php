<div class="ui-card overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white text-amber-600 shadow-sm ring-1 ring-slate-200/80">
                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
            <h3 class="text-base font-semibold text-slate-900">{{ __('Payment & due dates') }}</h3>
        </div>
        @if(auth()->user()->current_company_id)
            <a href="{{ route('invoices.index', ['payment' => 'unpaid']) }}" wire:navigate
               class="text-sm font-medium text-brand-700 hover:text-brand-800 hover:underline">{{ __('Open invoices') }} →</a>
        @endif
    </div>

    @if (! auth()->user()->current_company_id)
        <p class="px-6 py-6 text-sm text-slate-500">{{ __('Select a company first (Companies).') }}</p>
    @else
        <div class="grid gap-4 px-6 py-5 sm:grid-cols-3">
            <a href="{{ route('invoices.index', ['payment' => 'unpaid']) }}" wire:navigate
               class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-brand-200 hover:shadow-md">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Unpaid') }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-slate-900">{{ $unpaidCount }}</p>
            </a>
            <a href="{{ route('invoices.index', ['payment' => 'overdue']) }}" wire:navigate
               class="rounded-xl border border-amber-200/80 bg-amber-50/40 p-4 shadow-sm transition hover:border-amber-300 hover:shadow-md">
                <p class="text-xs font-medium uppercase tracking-wide text-amber-800">{{ __('Overdue') }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-amber-950">{{ $overdueCount }}</p>
            </a>
            <a href="{{ route('invoices.index', ['payment' => 'due_soon']) }}" wire:navigate
               class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-violet-200 hover:shadow-md">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Due within 14 days') }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-slate-900">{{ $dueSoonCount }}</p>
            </a>
        </div>

        @if($overdueSample->isNotEmpty())
            <div class="border-t border-slate-100 px-6 py-4">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Next overdue items') }}</p>
                <ul class="divide-y divide-slate-100 rounded-lg border border-slate-200 bg-white text-sm">
                    @foreach($overdueSample as $inv)
                        <li class="flex flex-wrap items-center justify-between gap-2 px-3 py-2">
                            <span class="font-mono text-slate-800">{{ \Illuminate\Support\Str::limit($inv->invoice_number, 20) }}</span>
                            <span class="min-w-0 flex-1 truncate text-slate-600" title="{{ $inv->supplier_name }}">{{ $inv->supplier_name ?? '—' }}</span>
                            <span class="tabular-nums text-amber-800">{{ $inv->due_at?->format('Y-m-d') }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif
</div>
