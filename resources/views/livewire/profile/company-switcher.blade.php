<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public int $current_company_id = 0;

    public function mount(): void
    {
        $this->current_company_id = Auth::user()->current_company_id ?? 0;
    }

    public function switchCompany(): void
    {
        $user = Auth::user();
        $company = $user->companies()->where('companies.id', $this->current_company_id)->first();

        if (! $company) {
            $this->addError('current_company_id', __('You are not a member of that company.'));
            return;
        }

        $user->switchToCompany($company);
        $this->dispatch('company-switched');
        $this->redirect(route('dashboard'), navigate: true);
    }

    public function getCompaniesProperty()
    {
        return Auth::user()->companies()->orderBy('name')->get();
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-semibold text-slate-900">{{ __('Active Company') }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ __('Switch between the companies you have access to.') }}</p>
    </header>

    @if($this->companies->count() > 1)
        <form wire:submit="switchCompany" class="mt-6 space-y-6">
            <div>
                <x-input-label for="profile_company" :value="__('Company')" />
                <select wire:model="current_company_id" id="profile_company" class="ui-input mt-1 block w-full max-w-xs">
                    @foreach($this->companies as $company)
                        <option value="{{ $company->id }}">{{ $company->name }}</option>
                    @endforeach
                </select>
                <x-input-error class="mt-2" :messages="$errors->get('current_company_id')" />
            </div>

            <div class="flex items-center gap-4">
                <x-primary-button>{{ __('Switch') }}</x-primary-button>

                <x-action-message class="me-3" on="company-switched">
                    {{ __('Switched.') }}
                </x-action-message>
            </div>
        </form>
    @else
        <p class="mt-6 text-sm text-slate-600">
            {{ __('You are currently in :company.', ['company' => $this->companies->first()?->name ?? '—']) }}
        </p>
    @endif
</section>
