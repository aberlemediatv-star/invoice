<x-app-layout>
    <x-slot name="header">
        <h2 class="ui-page-title">
            {{ __('Outgoing invoices') }}
        </h2>
    </x-slot>

    <livewire:invoices.writer />
</x-app-layout>
