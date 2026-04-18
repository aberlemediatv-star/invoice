<div class="py-12">
    <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
        <div class="ui-card flex flex-wrap items-end gap-4 p-6">
            <div>
                <x-input-label for="from" :value="__('From')" />
                <x-text-input wire:model.live="from" id="from" type="date" class="mt-1 block" />
            </div>
            <div>
                <x-input-label for="to" :value="__('To')" />
                <x-text-input wire:model.live="to" id="to" type="date" class="mt-1 block" />
            </div>
        </div>

        <div class="ui-card space-y-4 overflow-hidden p-6">
            <div class="flex items-baseline justify-between">
                <h3 class="text-lg font-semibold text-slate-900">{{ __('Period total') }}</h3>
                <span class="text-2xl font-semibold tabular-nums text-slate-900">{{ number_format($summary['net'], 2) }}</span>
            </div>
            <div class="-mx-6 overflow-x-auto border-y border-slate-200 sm:mx-0 sm:rounded-lg sm:border">
                <table class="ui-table min-w-full">
                    <thead>
                        <tr>
                            <th>{{ __('Month') }}</th>
                            <th>{{ __('Amount') }}</th>
                            <th>{{ __('Count') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($summary['rows'] as $row)
                            <tr>
                                <td>{{ $row['month'] }}</td>
                                <td>{{ number_format($row['amount'], 2) }}</td>
                                <td>{{ $row['count'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="!whitespace-normal text-slate-500">{{ __('No invoices in range.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-slate-500">{{ __('Net amounts are invoice totals; extend with tax lines for VAT breakdown.') }}</p>
        </div>
    </div>
</div>
