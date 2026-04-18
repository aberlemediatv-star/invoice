<?php

namespace App\Livewire\Dashboard;

use App\Models\Invoice;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Unpaid / overdue / due-soon summary (similar to invoice cockpit widgets in GetMyInvoices-style tools).
 */
class PaymentOverview extends Component
{
    public function render(): View
    {
        $companyId = auth()->user()->current_company_id;

        if (! $companyId) {
            return view('livewire.dashboard.payment-overview', [
                'unpaidCount' => 0,
                'overdueCount' => 0,
                'dueSoonCount' => 0,
                'overdueSample' => collect(),
            ]);
        }

        $base = Invoice::query()
            ->where('company_id', $companyId)
            ->where(function ($q): void {
                $q->where('payment_status', 'unpaid')->orWhereNull('payment_status');
            });

        $unpaidCount = (clone $base)->count();

        $today = now()->toDateString();
        $soonEnd = now()->addDays(14)->toDateString();

        $overdueCount = (clone $base)
            ->whereNotNull('due_at')
            ->whereDate('due_at', '<', $today)
            ->count();

        $dueSoonCount = (clone $base)
            ->whereNotNull('due_at')
            ->whereDate('due_at', '>=', $today)
            ->whereDate('due_at', '<=', $soonEnd)
            ->count();

        /** @var Collection<int, Invoice> */
        $overdueSample = (clone $base)
            ->whereNotNull('due_at')
            ->whereDate('due_at', '<', $today)
            ->orderBy('due_at')
            ->limit(5)
            ->get(['id', 'invoice_number', 'supplier_name', 'due_at', 'amount', 'currency_code']);

        return view('livewire.dashboard.payment-overview', [
            'unpaidCount' => $unpaidCount,
            'overdueCount' => $overdueCount,
            'dueSoonCount' => $dueSoonCount,
            'overdueSample' => $overdueSample,
        ]);
    }
}
