<?php

namespace App\Livewire\Settings;

use Illuminate\Contracts\View\View;
use Livewire\Component;

class LocaleSwitcher extends Component
{
    public string $locale = 'en';

    public function mount(): void
    {
        $this->locale = app()->getLocale();
    }

    public function updatedLocale(string $value): void
    {
        if (! in_array($value, config('app.supported_locales', ['en']), true)) {
            return;
        }
        session(['locale' => $value]);
        auth()->user()?->update(['locale' => $value]);
        $this->redirect(request()->header('Referer') ?: route('dashboard'), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.settings.locale-switcher');
    }
}
