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
    <body class="font-sans antialiased bg-slate-100 text-slate-900">
        <div class="flex min-h-screen flex-col">
            <div class="h-1 bg-gradient-to-r from-brand-600 via-violet-600 to-indigo-700" aria-hidden="true"></div>

            <livewire:layout.navigation />

            @if (isset($header))
                <header class="border-b border-slate-200/90 bg-white/95 shadow-sm backdrop-blur supports-[backdrop-filter]:bg-white/85">
                    <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endif

            <main class="flex-1">
                {{ $slot }}
            </main>

            <footer class="mt-auto border-t border-slate-200/90 bg-white px-4 py-8 sm:px-6 lg:px-8">
                <div class="mx-auto flex max-w-7xl flex-col items-center gap-6">
                    <div class="flex w-full justify-center border-b border-slate-100 pb-6">
                        <livewire:settings.locale-switcher />
                    </div>
                    <div class="flex w-full flex-col items-center justify-between gap-3 text-xs text-slate-500 sm:flex-row">
                        <p class="text-center sm:text-start">{{ config('branding.copyright') }}</p>
                        <div class="flex flex-wrap justify-center gap-x-5 gap-y-1">
                            <a href="{{ route('legal.privacy') }}" class="text-slate-600 transition hover:text-brand-700">{{ __('Privacy') }}</a>
                            <a href="{{ route('legal.terms') }}" class="text-slate-600 transition hover:text-brand-700">{{ __('Terms') }}</a>
                            <a href="{{ route('legal.imprint') }}" class="text-slate-600 transition hover:text-brand-700">{{ __('Imprint') }}</a>
                            <span class="text-slate-400">{{ config('branding.app_url') }}</span>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </body>
</html>
