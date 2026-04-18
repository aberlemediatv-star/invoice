<?php

namespace App\Livewire\Dashboard;

use App\Services\Analytics\SpendingSummary;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class Stats extends Component
{
    public ?int $year = null;

    public function mount(): void
    {
        $this->year = $this->year ?? (int) now()->year;
    }

    public function render(SpendingSummary $summary): View
    {
        $companyId = auth()->user()->current_company_id;
        $year = max(1970, (int) ($this->year ?? now()->year));

        if (! $companyId) {
            return view('livewire.dashboard.stats', [
                'monthly' => [],
                'topSuppliers' => [],
            ]);
        }

        $cacheKey = "dashboard_stats:{$companyId}:{$year}";
        $ttl = 120;

        $data = Cache::remember($cacheKey, $ttl, fn () => [
            'monthly' => $summary->monthlyTotalsForCompany($companyId, $year),
            'topSuppliers' => $summary->topSuppliers($companyId, 8, $year),
        ]);

        return view('livewire.dashboard.stats', $data);
    }
}
