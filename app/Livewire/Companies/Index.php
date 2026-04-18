<?php

namespace App\Livewire\Companies;

use App\Models\Company;
use App\Models\Currency;
use App\Services\Companies\CompanyMergeService;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Component;

class Index extends Component
{
    public string $name = '';

    public string $country_code = 'DE';

    public string $default_locale = 'en';

    public ?int $base_currency_id = null;

    /** @var array<int, int|string> */
    public array $mergeIntoBySourceId = [];

    public ?int $billingCompanyId = null;

    public string $bp_legal_name = '';

    public string $bp_address_line1 = '';

    public string $bp_address_line2 = '';

    public string $bp_postal_code = '';

    public string $bp_city = '';

    public string $bp_state = '';

    public string $bp_vat_id = '';

    public string $bp_tax_number = '';

    public string $bp_registration_number = '';

    public string $bp_iban = '';

    public string $bp_bic = '';

    public string $bp_phone = '';

    public string $bp_billing_email = '';

    public string $bp_website = '';

    public string $bp_invoice_number_format = '';

    public function mount(): void
    {
        $this->base_currency_id = Currency::query()->where('code', 'EUR')->value('id');
        $this->loadBillingProfile();
    }

    public function loadBillingProfile(): void
    {
        $companyId = auth()->user()?->current_company_id;
        if (! $companyId) {
            $this->billingCompanyId = null;

            return;
        }

        $company = Company::query()->find($companyId);
        if (! $company) {
            return;
        }

        $this->billingCompanyId = $company->id;
        $this->bp_legal_name = (string) $company->legal_name;
        $this->bp_address_line1 = (string) $company->address_line1;
        $this->bp_address_line2 = (string) $company->address_line2;
        $this->bp_postal_code = (string) $company->postal_code;
        $this->bp_city = (string) $company->city;
        $this->bp_state = (string) $company->state;
        $this->bp_vat_id = (string) $company->vat_id;
        $this->bp_tax_number = (string) $company->tax_number;
        $this->bp_registration_number = (string) $company->registration_number;
        $this->bp_iban = (string) $company->iban;
        $this->bp_bic = (string) $company->bic;
        $this->bp_phone = (string) $company->phone;
        $this->bp_billing_email = (string) $company->billing_email;
        $this->bp_website = (string) $company->website;

        $settings = is_array($company->settings) ? $company->settings : [];
        $this->bp_invoice_number_format = (string) ($settings['invoice_number_format'] ?? 'OUT-{YEAR}-{SEQ:5}');
    }

    public function saveBillingProfile(): void
    {
        if (! $this->billingCompanyId) {
            return;
        }

        $user = auth()->user();
        abort_unless($user->companies()->where('companies.id', $this->billingCompanyId)->exists(), 403);

        $this->validate([
            'bp_legal_name' => ['nullable', 'string', 'max:255'],
            'bp_address_line1' => ['nullable', 'string', 'max:255'],
            'bp_address_line2' => ['nullable', 'string', 'max:255'],
            'bp_postal_code' => ['nullable', 'string', 'max:20'],
            'bp_city' => ['nullable', 'string', 'max:255'],
            'bp_state' => ['nullable', 'string', 'max:255'],
            'bp_vat_id' => ['nullable', 'string', 'max:64'],
            'bp_tax_number' => ['nullable', 'string', 'max:64'],
            'bp_registration_number' => ['nullable', 'string', 'max:64'],
            'bp_iban' => ['nullable', 'string', 'max:34'],
            'bp_bic' => ['nullable', 'string', 'max:11'],
            'bp_phone' => ['nullable', 'string', 'max:32'],
            'bp_billing_email' => ['nullable', 'email', 'max:255'],
            'bp_website' => ['nullable', 'string', 'max:255'],
            'bp_invoice_number_format' => ['nullable', 'string', 'max:128'],
        ]);

        $company = Company::query()->findOrFail($this->billingCompanyId);
        $company->update([
            'legal_name' => $this->bp_legal_name ?: null,
            'address_line1' => $this->bp_address_line1 ?: null,
            'address_line2' => $this->bp_address_line2 ?: null,
            'postal_code' => $this->bp_postal_code ?: null,
            'city' => $this->bp_city ?: null,
            'state' => $this->bp_state ?: null,
            'vat_id' => $this->bp_vat_id ?: null,
            'tax_number' => $this->bp_tax_number ?: null,
            'registration_number' => $this->bp_registration_number ?: null,
            'iban' => $this->bp_iban ?: null,
            'bic' => $this->bp_bic ?: null,
            'phone' => $this->bp_phone ?: null,
            'billing_email' => $this->bp_billing_email ?: null,
            'website' => $this->bp_website ?: null,
        ]);

        $settings = is_array($company->settings) ? $company->settings : [];
        $settings['invoice_number_format'] = $this->bp_invoice_number_format ?: 'OUT-{YEAR}-{SEQ:5}';
        $company->update(['settings' => $settings]);

        session()->flash('status', __('Billing profile saved.'));
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'country_code' => ['required', 'string', 'size:2'],
            'default_locale' => ['required', 'string', 'max:5'],
            'base_currency_id' => ['nullable', 'exists:currencies,id'],
        ]);

        $company = Company::query()->create([
            'name' => $this->name,
            'country_code' => strtoupper($this->country_code),
            'default_locale' => $this->default_locale,
            'base_currency_id' => $this->base_currency_id,
        ]);

        auth()->user()->companies()->attach($company);

        $this->reset(['name', 'country_code', 'default_locale']);
        $this->default_locale = 'en';
        $this->base_currency_id = Currency::query()->where('code', 'EUR')->value('id');
        $this->dispatch('company-saved');
    }

    public function switchCompany(int $companyId): void
    {
        $company = Company::query()->findOrFail($companyId);
        auth()->user()->switchToCompany($company);
        $this->loadBillingProfile();
        $this->dispatch('company-switched');
    }

    public function mergeCompany(int $sourceId, CompanyMergeService $merger): void
    {
        $user = auth()->user();
        $source = Company::query()->findOrFail($sourceId);
        $targetId = (int) ($this->mergeIntoBySourceId[$sourceId] ?? 0);
        $target = Company::query()->find($targetId);

        if ($target === null || $targetId === 0) {
            $this->addError('merge', __('Select a target company.'));

            return;
        }

        try {
            $merger->mergeCompanies($source, $target, $user);
        } catch (InvalidArgumentException $e) {
            $this->addError('merge', $e->getMessage());

            return;
        }

        unset($this->mergeIntoBySourceId[$sourceId]);
        session()->flash('status', __('Companies merged.'));
        $this->dispatch('company-merged');
    }

    public function render(): View
    {
        $companies = auth()->user()->companies()->with('baseCurrency')->orderBy('name')->get();

        return view('livewire.companies.index', [
            'companies' => $companies,
            'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->get(),
        ]);
    }
}
