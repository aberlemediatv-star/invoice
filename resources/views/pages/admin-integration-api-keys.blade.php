<x-app-layout>
    <x-slot name="header">
        <div class="space-y-4">
            <a href="{{ route('integrations.index') }}" wire:navigate class="text-sm font-medium text-brand-700 hover:text-brand-900 hover:underline">{{ __('Back to integrations') }}</a>
            <x-admin-settings-subnav active="api-keys" />
            <h2 class="ui-page-title">{{ __('Admin: API keys') }}</h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
            <div class="ui-card p-6 sm:p-8">
                <livewire:admin.integration-api-keys />
            </div>
        </div>
    </div>
</x-app-layout>
