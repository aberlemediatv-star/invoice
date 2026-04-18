<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Jenssegers\Agent\Agent;
use Livewire\Volt\Component;

new class extends Component
{
    public string $password = '';

    public function getSessionsProperty(): array
    {
        if (config('session.driver') !== 'database') {
            return [];
        }

        return collect(
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', Auth::user()->getAuthIdentifier())
                ->orderByDesc('last_activity')
                ->get()
        )->map(function ($session) {
            $agent = $this->createAgent($session);

            return (object) [
                'id' => $session->id,
                'ip_address' => $session->ip_address ?? '—',
                'is_current_device' => $session->id === session()->getId(),
                'last_active' => Carbon::createFromTimestamp($session->last_activity)->diffForHumans(),
                'platform' => $agent->platform() ?: __('Unknown'),
                'browser' => $agent->browser() ?: __('Unknown'),
                'is_desktop' => $agent->isDesktop(),
            ];
        })->toArray();
    }

    public function logoutOtherBrowserSessions(): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        Auth::logoutOtherDevices($this->password);

        $this->deleteOtherSessionRecords();

        $this->password = '';
        $this->dispatch('other-sessions-logged-out');
    }

    private function deleteOtherSessionRecords(): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', Auth::user()->getAuthIdentifier())
            ->where('id', '!=', session()->getId())
            ->delete();
    }

    private function createAgent(object $session): Agent
    {
        $agent = new Agent();
        $agent->setUserAgent($session->user_agent ?? '');
        return $agent;
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-semibold text-slate-900">{{ __('Browser Sessions') }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ __('Manage and log out your active sessions on other browsers and devices.') }}</p>
    </header>

    @if(config('session.driver') === 'database')
        <div class="mt-6 space-y-4">
            @foreach ($this->sessions as $session)
                <div class="flex items-center gap-4">
                    {{-- Device icon --}}
                    <div class="shrink-0 text-slate-400">
                        @if ($session->is_desktop)
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25A2.25 2.25 0 0 1 5.25 3h13.5A2.25 2.25 0 0 1 21 5.25Z" />
                            </svg>
                        @else
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                            </svg>
                        @endif
                    </div>

                    <div>
                        <div class="text-sm text-slate-700">
                            {{ $session->platform }} — {{ $session->browser }}
                        </div>
                        <div class="text-xs text-slate-500">
                            {{ $session->ip_address }}
                            ·
                            @if ($session->is_current_device)
                                <span class="font-semibold text-emerald-600">{{ __('This device') }}</span>
                            @else
                                {{ __('Last active') }} {{ $session->last_active }}
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if(count($this->sessions) > 1)
            <div class="mt-6">
                <x-danger-button x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-logout-sessions')">
                    {{ __('Log Out Other Sessions') }}
                </x-danger-button>
            </div>

            <x-modal name="confirm-logout-sessions" focusable>
                <form wire:submit="logoutOtherBrowserSessions" class="p-6">
                    <h2 class="text-lg font-semibold text-slate-900">{{ __('Log Out Other Sessions') }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ __('Please enter your password to confirm you would like to log out of your other browser sessions.') }}</p>

                    <div class="mt-6">
                        <x-input-label for="logout_password" value="{{ __('Password') }}" class="sr-only" />
                        <x-text-input wire:model="password" id="logout_password" name="password" type="password" class="mt-1 block w-3/4" placeholder="{{ __('Password') }}" />
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    <div class="mt-6 flex justify-end">
                        <x-secondary-button x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                        <x-danger-button class="ms-3">{{ __('Log Out Other Sessions') }}</x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endif
    @else
        <p class="mt-6 text-sm text-slate-500">{{ __('Session management is not available for the current session driver.') }}</p>
    @endif
</section>
