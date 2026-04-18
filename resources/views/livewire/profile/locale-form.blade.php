<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $locale = 'en';

    public function mount(): void
    {
        $this->locale = Auth::user()->locale ?? app()->getLocale();
    }

    public function save(): void
    {
        $supported = config('app.supported_locales', ['en']);
        if (! in_array($this->locale, $supported, true)) {
            return;
        }

        $user = Auth::user();
        $user->update(['locale' => $this->locale]);
        session(['locale' => $this->locale]);
        app()->setLocale($this->locale);

        $this->dispatch('locale-saved');
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-semibold text-slate-900">{{ __('Language') }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ __('Choose your preferred display language.') }}</p>
    </header>

    <form wire:submit="save" class="mt-6 space-y-6">
        <div>
            <x-input-label for="profile_locale" :value="__('Language')" />
            <select wire:model="locale" id="profile_locale" class="ui-input mt-1 block w-full max-w-xs">
                <x-locale-select-options />
            </select>
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            <x-action-message class="me-3" on="locale-saved">
                {{ __('Saved.') }}
            </x-action-message>
        </div>
    </form>
</section>
