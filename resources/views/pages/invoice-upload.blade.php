<x-app-layout>
    <x-slot name="header">
        <h2 class="ui-page-title">
            {{ __('Upload invoice') }}
        </h2>
    </x-slot>

    <livewire:invoices.upload />
</x-app-layout>
