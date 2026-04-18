<x-app-layout>
    <x-slot name="header">
        <h2 class="ui-page-title">
            {{ __('Tax summary') }}
        </h2>
    </x-slot>

    <livewire:reports.tax-summary />
</x-app-layout>
