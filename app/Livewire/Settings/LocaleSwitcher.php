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
        $this->redirect($this->safeReferer(), navigate: true);
    }

    private function safeReferer(): string
    {
        $fallback = route('dashboard');
        $referer = (string) request()->header('Referer', '');
        if ($referer === '') {
            return $fallback;
        }

        $refHost = parse_url($referer, PHP_URL_HOST);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if ($refHost === null || $appHost === null || strcasecmp($refHost, $appHost) !== 0) {
            return $fallback;
        }

        return $referer;
    }

    public function render(): View
    {
        return view('livewire.settings.locale-switcher');
    }
}
