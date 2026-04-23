<?php

namespace App\Livewire\Reports;

use App\Services\Tax\VatSummaryService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class TaxSummary extends Component
{
    public string $from = '';

    public string $to = '';

    protected function rules(): array
    {
        return [
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ];
    }

    public function mount(): void
    {
        $this->from = now()->startOfQuarter()->toDateString();
        $this->to = now()->toDateString();
    }

    public function updatedFrom(): void
    {
        $this->validateOnly('from');
    }

    public function updatedTo(): void
    {
        $this->validateOnly('to');
    }

    public function render(VatSummaryService $vat): View
    {
        $companyId = auth()->user()->current_company_id;

        $empty = ['net' => 0.0, 'rows' => []];

        if (! $companyId) {
            return view('livewire.reports.tax-summary', ['summary' => $empty]);
        }

        try {
            $from = Carbon::parse($this->from)->startOfDay();
            $to = Carbon::parse($this->to)->endOfDay();
        } catch (\Throwable) {
            $this->addError('from', __('Enter a valid date range.'));

            return view('livewire.reports.tax-summary', ['summary' => $empty]);
        }

        return view('livewire.reports.tax-summary', [
            'summary' => $vat->summarizeCompanyPeriod($companyId, $from, $to),
        ]);
    }
}
