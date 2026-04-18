@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title ?? config('app.name') }} — {{ config('branding.product', 'IMH Invoicer') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-slate-900">
        <div class="relative min-h-screen overflow-hidden bg-slate-100 px-4 py-10 sm:px-6 lg:px-8">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-brand-50/90 via-slate-100 to-slate-100" aria-hidden="true"></div>
            <div class="relative mx-auto max-w-3xl">
                <p class="mb-6 text-sm text-slate-600">
                    <a href="{{ url('/') }}" class="font-medium text-brand-700 transition hover:text-brand-800">{{ __('Home') }}</a>
                </p>
                <div class="rounded-2xl border border-slate-200/90 bg-white/95 p-8 shadow-ui-md backdrop-blur sm:p-10">
                    {{ $slot }}
                </div>
                <footer class="mt-10 text-center text-xs text-slate-500">
                    {{ config('branding.copyright') }}
                    <span class="mt-2 block text-slate-400">{{ config('branding.app_url') }}</span>
                </footer>
            </div>
        </div>
    </body>
</html>
