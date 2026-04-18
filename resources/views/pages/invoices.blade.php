<x-app-layout>
    <x-slot name="header">
        <h2 class="ui-page-title">
            {{ __('Invoices') }}
        </h2>
    </x-slot>

    <livewire:invoices.index />
</x-app-layout>
