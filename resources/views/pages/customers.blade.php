<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Customers') }}
        </h2>
    </x-slot>

    <livewire:customers.index />
</x-app-layout>
