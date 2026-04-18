<?php

namespace App\Livewire\Suppliers;

use App\Models\Supplier;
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

    public function save(): void
    {
        $companyId = auth()->user()->current_company_id;
        if (! $companyId) {
            return;
        }

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        Supplier::query()->create([
            'company_id' => $companyId,
            'name' => $this->name,
            'tax_id' => $this->tax_id ?: null,
            'country_code' => $this->country_code ? strtoupper($this->country_code) : null,
            'email' => $this->email ?: null,
        ]);

        $this->reset(['name', 'tax_id', 'country_code', 'email']);
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $companyId = auth()->user()->current_company_id;
        if (! $companyId) {
            return;
        }

        Supplier::query()->where('company_id', $companyId)->whereKey($id)->delete();
        session()->flash('status', __('Supplier deleted.'));
    }

    public function render(): View
    {
        $companyId = auth()->user()->current_company_id;

        $suppliers = $companyId
            ? Supplier::query()->where('company_id', $companyId)->orderBy('name')->paginate(15)
            : Supplier::query()->whereRaw('1 = 0')->paginate();

        return view('livewire.suppliers.index', [
            'suppliers' => $suppliers,
        ]);
    }
}
