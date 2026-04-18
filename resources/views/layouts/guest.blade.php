<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'IMH Invoicer') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased">
        <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-slate-100 px-4 py-10 sm:px-6">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-brand-100/80 via-slate-100 to-slate-100" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -left-32 top-20 h-72 w-72 rounded-full bg-violet-300/30 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -right-20 bottom-10 h-64 w-64 rounded-full bg-brand-400/20 blur-3xl" aria-hidden="true"></div>

            <div class="relative mb-8 text-center">
                <a href="/" wire:navigate class="inline-flex flex-col items-center gap-3">
                    <x-application-logo class="h-12 w-12" />
                    <span class="text-xl font-bold tracking-tight text-slate-900">{{ config('app.name') }}</span>
                </a>
            </div>

            <div class="relative w-full max-w-md">
                <div class="rounded-2xl border border-slate-200/90 bg-white/95 p-8 shadow-ui-md backdrop-blur supports-[backdrop-filter]:bg-white/90 sm:p-10">
                    {{ $slot }}
                </div>
            </div>

            <div class="relative mt-8 flex flex-col items-center gap-4">
                <a href="/" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition hover:text-brand-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
                    {{ __('Back to home') }}
                </a>
                <livewire:settings.locale-switcher />
                <p class="text-center text-xs text-slate-400">
                    {{ config('branding.copyright') }}
                </p>
            </div>
        </div>
    </body>
</html>
