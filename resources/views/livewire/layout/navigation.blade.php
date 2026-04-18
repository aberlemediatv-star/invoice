<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

@php
    $invoicesActive = request()->routeIs('invoices.index') || request()->routeIs('invoices.outgoing') || request()->routeIs('invoices.upload');
    $contactsActive = request()->routeIs('suppliers.index') || request()->routeIs('customers.index');
    $settingsActive = request()->routeIs('companies.index') || request()->routeIs('currencies.index') || request()->routeIs('portals.index') || request()->routeIs('integrations.index') || request()->routeIs('integrations.quickbooks.*') || request()->routeIs('integrations.buchhaltungsbutler.*') || request()->routeIs('integrations.accounting.*') || request()->routeIs('admin.integration-api-keys') || request()->routeIs('admin.translation-modules') || request()->routeIs('cloud-import.*') || request()->routeIs('profile');
    $isServerAdmin = auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin']);
@endphp

<nav x-data="{ open: false }" class="sticky top-0 z-40 border-b border-slate-200/90 bg-white/90 shadow-sm backdrop-blur supports-[backdrop-filter]:bg-white/80">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-x-4">
            <div class="flex items-center gap-x-1 sm:gap-x-2">
                {{-- Logo --}}
                <a href="{{ route('dashboard') }}" class="flex shrink-0 items-center gap-2.5 pr-4 font-semibold tracking-tight text-slate-900 sm:pr-6" wire:navigate>
                    <x-application-logo class="block h-8 w-8" />
                    <span class="hidden lg:inline">{{ config('app.name') }}</span>
                </a>

                {{-- Desktop navigation --}}
                <div class="hidden items-center gap-x-1 sm:flex">
                    {{-- Dashboard --}}
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </x-nav-link>

                    {{-- Invoices dropdown --}}
                    <div class="relative" x-data="{ dropOpen: false }" @mouseenter="dropOpen = true" @mouseleave="dropOpen = false">
                        <button
                            type="button"
                            @click="dropOpen = !dropOpen"
                            class="inline-flex items-center gap-1 border-b-2 px-1 pt-1 text-sm font-medium leading-5 transition duration-150 ease-in-out focus:outline-none {{ $invoicesActive ? 'border-brand-600 text-brand-800' : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900' }}"
                        >
                            {{ __('Invoices') }}
                            <svg class="h-3.5 w-3.5 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div
                            x-show="dropOpen"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 translate-y-1"
                            class="absolute left-0 z-50 mt-1 w-56 rounded-lg border border-slate-200 bg-white py-1 shadow-lg ring-1 ring-black/5"
                            style="display: none;"
                        >
                            <div class="px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Invoices') }}</div>
                            <a href="{{ route('invoices.index') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm transition {{ request()->routeIs('invoices.index') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">
                                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                {{ __('Incoming') }}
                            </a>
                            <a href="{{ route('invoices.outgoing') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm transition {{ request()->routeIs('invoices.outgoing') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">
                                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                {{ __('Outgoing') }}
                            </a>
                            <div class="my-1 border-t border-slate-100"></div>
                            <a href="{{ route('invoices.upload') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm transition {{ request()->routeIs('invoices.upload') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">
                                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                {{ __('Upload') }}
                            </a>
                        </div>
                    </div>

                    {{-- Contacts dropdown --}}
                    <div class="relative" x-data="{ dropOpen: false }" @mouseenter="dropOpen = true" @mouseleave="dropOpen = false">
                        <button
                            type="button"
                            @click="dropOpen = !dropOpen"
                            class="inline-flex items-center gap-1 border-b-2 px-1 pt-1 text-sm font-medium leading-5 transition duration-150 ease-in-out focus:outline-none {{ $contactsActive ? 'border-brand-600 text-brand-800' : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900' }}"
                        >
                            {{ __('Contacts') }}
                            <svg class="h-3.5 w-3.5 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div
                            x-show="dropOpen"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 translate-y-1"
                            class="absolute left-0 z-50 mt-1 w-52 rounded-lg border border-slate-200 bg-white py-1 shadow-lg ring-1 ring-black/5"
                            style="display: none;"
                        >
                            <a href="{{ route('suppliers.index') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm transition {{ request()->routeIs('suppliers.index') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">
                                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                {{ __('Suppliers') }}
                            </a>
                            <a href="{{ route('customers.index') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm transition {{ request()->routeIs('customers.index') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">
                                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                {{ __('Customers') }}
                            </a>
                        </div>
                    </div>

                    {{-- Reports --}}
                    <x-nav-link :href="route('reports.tax')" :active="request()->routeIs('reports.tax')" wire:navigate>
                        {{ __('Reports') }}
                    </x-nav-link>

                    {{-- Settings dropdown --}}
                    <div class="relative" x-data="{ dropOpen: false }" @mouseenter="dropOpen = true" @mouseleave="dropOpen = false">
                        <button
                            type="button"
                            @click="dropOpen = !dropOpen"
                            class="inline-flex items-center gap-1 border-b-2 px-1 pt-1 text-sm font-medium leading-5 transition duration-150 ease-in-out focus:outline-none {{ $settingsActive ? 'border-brand-600 text-brand-800' : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900' }}"
                        >
                            {{ __('Settings') }}
                            <svg class="h-3.5 w-3.5 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div
                            x-show="dropOpen"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 translate-y-1"
                            class="absolute left-0 z-50 mt-1 max-h-[min(32rem,85vh)] w-60 overflow-y-auto overscroll-contain rounded-lg border border-slate-200 bg-white py-1 shadow-lg ring-1 ring-black/5"
                            style="display: none;"
                        >
                            <div class="px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Organization') }}</div>
                            <a href="{{ route('companies.index') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm transition {{ request()->routeIs('companies.index') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">
                                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                {{ __('Companies') }}
                            </a>
                            <a href="{{ route('currencies.index') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm transition {{ request()->routeIs('currencies.index') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">
                                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                {{ __('Currencies') }}
                            </a>
                            <a href="{{ route('portals.index') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm transition {{ request()->routeIs('portals.index') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">
                                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9"/></svg>
                                {{ __('Portals') }}
                            </a>
                            @if ($isServerAdmin)
                                <div class="my-1 border-t border-slate-100"></div>
                                <div class="px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Administration') }}</div>
                                <a href="{{ route('admin.translation-modules') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm transition {{ request()->routeIs('admin.translation-modules') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">
                                    <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m10.5 21 5.25-11.25L21 21M3 5.621a48.474 48.474 0 0 1 6-.371m0 0c1.12 0 2.233.038 3.334.114M9 5.25V3m3.334 2.364C11.176 10.658 7.69 15.08 3 17.502m9.334-12.138c.896.061 1.785.147 2.666.257m-4.589 8.495a18.023 18.023 0 0 1-3.827-5.802"/></svg>
                                    {{ __('Languages & translations') }}
                                </a>
                                <a href="{{ route('admin.integration-api-keys') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm transition {{ request()->routeIs('admin.integration-api-keys') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">
                                    <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H3.75v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/></svg>
                                    {{ __('Admin: API keys') }}
                                </a>
                            @endif
                            <div class="my-1 border-t border-slate-100"></div>
                            <div class="px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Connections') }}</div>
                            <a href="{{ route('integrations.index') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm transition {{ request()->routeIs('integrations.*') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">
                                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                                {{ __('Integrations') }}
                            </a>
                            <a href="{{ route('cloud-import.index') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm transition {{ request()->routeIs('cloud-import.*') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">
                                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                                {{ __('Cloud import') }}
                            </a>
                            <div class="my-1 border-t border-slate-100"></div>
                            <div class="px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Account') }}</div>
                            <a href="{{ route('profile') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm transition {{ request()->routeIs('profile') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">
                                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                                {{ __('Profile') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right side: user dropdown --}}
            <div class="hidden shrink-0 sm:flex sm:items-center">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button type="button" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-1">
                            <div class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name.charAt(0).toUpperCase()" x-on:profile-updated.window="name = $event.detail.name"></div>
                            <div x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name" class="hidden lg:block"></div>
                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile')" wire:navigate>
                            {{ __('Profile') }}
                        </x-dropdown-link>
                        <button wire:click="logout" class="w-full text-start">
                            <x-dropdown-link>
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </button>
                    </x-slot>
                </x-dropdown>
            </div>

            {{-- Mobile hamburger --}}
            <div class="-me-2 flex items-center sm:hidden">
                <button type="button" @click="open = !open" class="inline-flex items-center justify-center rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': !open}" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': !open, 'inline-flex': open}" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile navigation --}}
    <div :class="{'block': open, 'hidden': !open}" class="hidden sm:hidden">
        <div class="space-y-1 pb-3 pt-2">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate>
                {{ __('Dashboard') }}
            </x-responsive-nav-link>

            {{-- Invoices section --}}
            <div class="px-4 pb-1 pt-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Invoices') }}</div>
            <x-responsive-nav-link :href="route('invoices.index')" :active="request()->routeIs('invoices.index')" wire:navigate>
                {{ __('Incoming') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('invoices.outgoing')" :active="request()->routeIs('invoices.outgoing')" wire:navigate>
                {{ __('Outgoing') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('invoices.upload')" :active="request()->routeIs('invoices.upload')" wire:navigate>
                {{ __('Upload') }}
            </x-responsive-nav-link>

            {{-- Contacts section --}}
            <div class="px-4 pb-1 pt-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Contacts') }}</div>
            <x-responsive-nav-link :href="route('suppliers.index')" :active="request()->routeIs('suppliers.index')" wire:navigate>
                {{ __('Suppliers') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('customers.index')" :active="request()->routeIs('customers.index')" wire:navigate>
                {{ __('Customers') }}
            </x-responsive-nav-link>

            {{-- Reports --}}
            <div class="px-4 pb-1 pt-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Reports') }}</div>
            <x-responsive-nav-link :href="route('reports.tax')" :active="request()->routeIs('reports.tax')" wire:navigate>
                {{ __('Tax summary') }}
            </x-responsive-nav-link>

            {{-- Settings section --}}
            <div class="px-4 pb-1 pt-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Settings') }}</div>
            <x-responsive-nav-link :href="route('companies.index')" :active="request()->routeIs('companies.index')" wire:navigate>
                {{ __('Companies') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('currencies.index')" :active="request()->routeIs('currencies.index')" wire:navigate>
                {{ __('Currencies') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('portals.index')" :active="request()->routeIs('portals.index')" wire:navigate>
                {{ __('Portals') }}
            </x-responsive-nav-link>
            @if ($isServerAdmin)
                <div class="px-4 pb-0 pt-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Administration') }}</div>
                <x-responsive-nav-link :href="route('admin.translation-modules')" :active="request()->routeIs('admin.translation-modules')" wire:navigate>
                    {{ __('Languages & translations') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.integration-api-keys')" :active="request()->routeIs('admin.integration-api-keys')" wire:navigate>
                    {{ __('Admin: API keys') }}
                </x-responsive-nav-link>
            @endif
            <div class="px-4 pb-0 pt-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Connections') }}</div>
            <x-responsive-nav-link :href="route('integrations.index')" :active="request()->routeIs('integrations.index') || request()->routeIs('integrations.quickbooks.*') || request()->routeIs('integrations.buchhaltungsbutler.*') || request()->routeIs('integrations.accounting.*')" wire:navigate>
                {{ __('Integrations') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('cloud-import.index')" :active="request()->routeIs('cloud-import.*')" wire:navigate>
                {{ __('Cloud import') }}
            </x-responsive-nav-link>
        </div>

        {{-- Mobile user section --}}
        <div class="border-t border-slate-200 pb-1 pt-4">
            <div class="flex items-center gap-3 px-4">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-700" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name.charAt(0).toUpperCase()" x-on:profile-updated.window="name = $event.detail.name"></div>
                <div>
                    <div class="text-base font-medium text-slate-900" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                    <div class="text-sm text-slate-500">{{ auth()->user()->email }}</div>
                </div>
            </div>
            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile')" wire:navigate>
                    {{ __('Profile') }}
                </x-responsive-nav-link>
                <button wire:click="logout" class="w-full text-start">
                    <x-responsive-nav-link>
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </button>
            </div>
        </div>
    </div>
</nav>
