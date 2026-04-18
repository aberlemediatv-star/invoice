<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ __('One place for supplier invoices, exports, and compliance reporting.') }}">

        <title>{{ config('app.name', 'Invoicer') }} — {{ __('Home') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-gradient-to-b from-slate-50 via-white to-slate-100 font-sans antialiased text-slate-900">
        <div class="relative flex min-h-screen flex-col overflow-hidden">
            <div class="h-1 w-full bg-gradient-to-r from-brand-500 via-brand-600 to-brand-500" aria-hidden="true"></div>

            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-brand-50/90 via-transparent to-transparent" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -left-24 top-32 h-72 w-72 rounded-full bg-violet-200/35 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -right-16 bottom-24 h-64 w-64 rounded-full bg-brand-300/25 blur-3xl" aria-hidden="true"></div>

            <header class="relative border-b border-slate-200/80 bg-white/85 backdrop-blur-sm">
                <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-6 py-4">
                    <a href="{{ url('/') }}" class="flex items-center gap-2.5 text-lg font-semibold tracking-tight text-slate-900">
                        <x-application-logo class="h-8 w-8" />
                        {{ config('app.name', 'Invoicer') }}
                    </a>
                    @if (Route::has('login'))
                        <livewire:welcome.navigation />
                    @endif
                </div>
            </header>

            <main class="relative flex flex-1 flex-col items-center justify-center px-6 py-16">
                <div class="max-w-xl text-center">
                    <p class="mb-4 text-xs font-semibold uppercase tracking-wider text-brand-700">
                        {{ config('branding.product', config('app.name')) }}
                    </p>
                    <h1 class="text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl">
                        {{ __('Invoice collection & compliance') }}
                    </h1>
                    <p class="mt-4 text-lg text-slate-600">
                        {{ __('Collect supplier invoices, run collectors, exports, and reports in one place.') }}
                    </p>

                    <div class="mx-auto mt-8 flex max-w-md flex-wrap justify-center gap-2 text-xs font-medium text-slate-600">
                        <span class="rounded-full border border-slate-200/90 bg-white/80 px-3 py-1.5 shadow-ui backdrop-blur-sm">{{ __('Suppliers') }}</span>
                        <span class="rounded-full border border-slate-200/90 bg-white/80 px-3 py-1.5 shadow-ui backdrop-blur-sm">{{ __('Invoices') }}</span>
                        <span class="rounded-full border border-slate-200/90 bg-white/80 px-3 py-1.5 shadow-ui backdrop-blur-sm">{{ __('Tax summary') }}</span>
                    </div>

                    @guest
                        <div class="mt-10 flex flex-wrap items-center justify-center gap-4">
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex items-center rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-medium text-white shadow-ui transition hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2"
                            >
                                {{ __('Log in') }}
                            </a>
                            @if (Route::has('register'))
                                <a
                                    href="{{ route('register') }}"
                                    class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 shadow-ui transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2"
                                >
                                    {{ __('Register') }}
                                </a>
                            @endif
                        </div>
                    @endguest
                </div>
            </main>

            <footer class="relative border-t border-slate-200/80 py-8 text-center text-xs text-slate-500">
                <div class="mb-4 flex justify-center">
                    <livewire:settings.locale-switcher />
                </div>
                @if (config('branding.copyright'))
                    <p>{{ config('branding.copyright') }}</p>
                @endif
                @if (config('branding.owner_url'))
                    <p class="mt-1">
                        <a href="{{ config('branding.owner_url') }}" class="font-medium text-brand-700 hover:text-brand-600" target="_blank" rel="noopener noreferrer">
                            {{ parse_url((string) config('branding.owner_url'), PHP_URL_HOST) ?: config('branding.owner_url') }}
                        </a>
                    </p>
                @endif
            </footer>
        </div>
    </body>
</html>
