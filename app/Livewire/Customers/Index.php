<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;
    public string $name = '';

    public string $tax_id = '';

    public string $country_code = '';

    public string $email = '';

    public string $address_line1 = '';

    public string $address_line2 = '';

    public string $address_postal_code = '';

    public string $address_city = '';

    public function save(): void
    {
        $companyId = auth()->user()?->current_company_id;
        if (! $companyId) {
            $this->addError('name', __('Select a company first (Companies).'));

            return;
        }

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'country_code' => ['nullable', 'string', 'max:2'],
            'email' => ['nullable', 'email', 'max:255'],
            'address_line1' => ['nullable', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'address_postal_code' => ['nullable', 'string', 'max:20'],
            'address_city' => ['nullable', 'string', 'max:255'],
        ]);

        Customer::query()->create([
            'company_id' => $companyId,
            'name' => $this->name,
            'tax_id' => $this->tax_id ?: null,
            'country_code' => $this->country_code ? strtoupper($this->country_code) : null,
            'email' => $this->email ?: null,
            'address' => [
                'line1' => $this->address_line1,
                'line2' => $this->address_line2,
                'postal_code' => $this->address_postal_code,
                'city' => $this->address_city,
            ],
        ]);

        $this->reset(['name', 'tax_id', 'country_code', 'email', 'address_line1', 'address_line2', 'address_postal_code', 'address_city']);
        $this->resetPage();
        session()->flash('status', __('Customer saved.'));
    }

    public function deleteCustomer(int $id): void
    {
        $companyId = auth()->user()?->current_company_id;
        if (! $companyId) {
            $this->addError('name', __('Select a company first (Companies).'));

            return;
        }

        Customer::query()->where('company_id', $companyId)->whereKey($id)->delete();
        session()->flash('status', __('Customer deleted.'));
    }

    public function render(): View
    {
        $companyId = auth()->user()?->current_company_id;
        $customers = $companyId
            ? Customer::query()->where('company_id', $companyId)->orderBy('name')->paginate(20)
            : Customer::query()->whereRaw('1 = 0')->paginate();

        return view('livewire.customers.index', [
            'customers' => $customers,
        ]);
    }
}
