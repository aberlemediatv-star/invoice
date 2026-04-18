<x-app-layout>
    <x-slot name="header">
        <h2 class="ui-page-title">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">

            {{-- Profile information --}}
            <div class="ui-card p-4 sm:p-8">
                <div class="max-w-xl">
                    <livewire:profile.update-profile-information-form />
                </div>
            </div>

            {{-- Language --}}
            <div class="ui-card p-4 sm:p-8">
                <div class="max-w-xl">
                    <livewire:profile.locale-form />
                </div>
            </div>

            {{-- Active company --}}
            <div class="ui-card p-4 sm:p-8">
                <div class="max-w-xl">
                    <livewire:profile.company-switcher />
                </div>
            </div>

            {{-- Update password --}}
            <div class="ui-card p-4 sm:p-8">
                <div class="max-w-xl">
                    <livewire:profile.update-password-form />
                </div>
            </div>

            {{-- Browser sessions --}}
            <div class="ui-card p-4 sm:p-8">
                <div class="max-w-xl">
                    <livewire:profile.browser-sessions />
                </div>
            </div>

            {{-- API tokens --}}
            <div class="ui-card p-4 sm:p-8">
                <div class="max-w-xl">
                    <livewire:profile.api-tokens />
                </div>
            </div>

            {{-- Integration API keys (admin only) --}}
            @if(auth()->user()->hasAnyRole(['admin', 'super-admin']))
                <div class="ui-card p-4 sm:p-8">
                    <livewire:admin.integration-api-keys />
                </div>
            @endif

            {{-- Delete account --}}
            <div class="ui-card p-4 sm:p-8">
                <div class="max-w-xl">
                    <livewire:profile.delete-user-form />
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
