<?php

namespace App\Livewire\Portals;

use App\Enums\InvoiceDirection;
use App\Enums\PortalCategory;
use App\Jobs\RunPortalCollectorJob;
use App\Models\Portal;
use App\Services\Collectors\CollectorRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Index extends Component
{
    public string $display_name = '';

    public string $collector_key = '';

    public string $cred_email = '';

    public string $cred_password = '';

    public string $cred_account_id = '';

    public string $invoice_direction = 'eingang';

    public function mount(CollectorRegistry $registry): void
    {
        $keys = array_keys($registry->all());
        $this->collector_key = $keys[0] ?? 'amazon_de';
    }

    public function save(CollectorRegistry $registry): void
    {
        $companyId = auth()->user()->current_company_id;
        if (! $companyId) {
            $this->addError('company', __('Select a company first (Companies).'));

            return;
        }

        $this->validate([
            'display_name' => ['required', 'string', 'max:255'],
            'collector_key' => ['required', 'string', 'max:64', Rule::in(array_keys($registry->all()))],
            'invoice_direction' => ['required', Rule::enum(InvoiceDirection::class)],
            'cred_email' => ['nullable', 'string', 'max:255'],
            'cred_password' => ['nullable', 'string', 'max:255'],
            'cred_account_id' => ['nullable', 'string', 'max:64'],
        ]);

        $credentials = array_filter([
            'email' => $this->cred_email,
            'password' => $this->cred_password,
        ]);
        $accountId = trim($this->cred_account_id);
        if ($accountId !== '') {
            $credentials['account_id'] = $accountId;
        }

        Portal::query()->create([
            'company_id' => $companyId,
            'collector_key' => $this->collector_key,
            'invoice_direction' => InvoiceDirection::from($this->invoice_direction),
            'display_name' => $this->display_name,
            'is_active' => true,
            'credentials_encrypted' => $credentials,
        ]);

        $this->reset(['display_name', 'cred_email', 'cred_password', 'cred_account_id']);
    }

    public function runNow(int $portalId): void
    {
        $companyId = auth()->user()->current_company_id;
        abort_unless(
            $companyId && Portal::query()->where('company_id', $companyId)->whereKey($portalId)->exists(),
            403
        );

        RunPortalCollectorJob::dispatch($portalId);
        session()->flash('status', __('Collector job queued.'));
    }

    public function render(CollectorRegistry $registry): View
    {
        $companyId = auth()->user()->current_company_id;

        $collectors = [];
        foreach ($registry->all() as $key => $class) {
            $collectors[$key] = app($class);
        }

        $buckets = [
            'amazon' => [],
            'cloud' => [],
            'hosting' => [],
            'saas' => [],
            'payment' => [],
            'telecom' => [],
            'shipping' => [],
            'travel' => [],
            'print' => [],
            'mobility' => [],
            'other' => [],
        ];

        foreach ($collectors as $key => $collector) {
            $bucket = match ($collector->category()) {
                PortalCategory::Ecommerce => 'amazon',
                PortalCategory::Cloud => 'cloud',
                PortalCategory::Hosting => 'hosting',
                PortalCategory::Saas => 'saas',
                PortalCategory::Payment => 'payment',
                PortalCategory::Telecom => 'telecom',
                PortalCategory::Shipping => 'shipping',
                PortalCategory::Travel => 'travel',
                PortalCategory::Print => 'print',
                PortalCategory::Mobility => 'mobility',
                PortalCategory::Energy,
                PortalCategory::Insurance,
                PortalCategory::Government => 'other',
            };
            $buckets[$bucket][$key] = $collector->name();
        }

        foreach ($buckets as $k => $opts) {
            asort($buckets[$k]);
        }

        $collectorGroups = [];
        $order = ['amazon', 'cloud', 'hosting', 'saas', 'payment', 'telecom', 'shipping', 'travel', 'print', 'mobility', 'other'];
        $labels = [
            'amazon' => __('Amazon & marketplaces'),
            'cloud' => __('Cloud & billing'),
            'hosting' => __('Hosting'),
            'saas' => __('SaaS'),
            'payment' => __('Payment processors'),
            'telecom' => __('Telecom'),
            'shipping' => __('Shipping & carriers'),
            'travel' => __('Airlines & rail'),
            'print' => __('Online print services'),
            'mobility' => __('Ride-hailing & mobility'),
            'other' => __('Other'),
        ];
        foreach ($order as $bucket) {
            if ($buckets[$bucket] !== []) {
                $collectorGroups[$labels[$bucket]] = $buckets[$bucket];
            }
        }

        $collectorTiers = [];
        foreach ($collectors as $key => $collector) {
            $collectorTiers[$key] = $collector->integrationTier();
        }

        return view('livewire.portals.index', [
            'collectorGroups' => $collectorGroups,
            'collectorTiers' => $collectorTiers,
            'portals' => $companyId
                ? Portal::query()->where('company_id', $companyId)->orderBy('display_name')->get()
                : collect(),
        ]);
    }
}
