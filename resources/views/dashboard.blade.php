<x-app-layout>
    <div class="py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            {{-- Hero: app branding + optional current company --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-gradient-to-br from-white via-slate-50/90 to-brand-50/50 shadow-ui ring-1 ring-slate-900/5">
                <div class="relative px-6 py-8 sm:px-8 sm:py-10">
                    <div class="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full bg-brand-400/15 blur-3xl" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute -bottom-12 left-1/3 h-40 w-40 rounded-full bg-violet-400/10 blur-3xl" aria-hidden="true"></div>

                    <div class="relative flex flex-col gap-8 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex gap-5 sm:gap-6">
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-white shadow-md ring-1 ring-slate-200/80 sm:h-20 sm:w-20">
                                <x-application-logo class="h-12 w-12 sm:h-14 sm:w-14" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">
                                    {{ __('Dashboard') }}
                                </p>
                                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">
                                    {{ config('app.name') }}
                                </h1>
                                <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-600">
                                    {{ __('One place for supplier invoices, exports, and compliance reporting.') }}
                                </p>
                            </div>
                        </div>

                        @php
                            $current = auth()->user()->currentCompany;
                        @endphp
                        @if ($current)
                            <div class="flex w-full shrink-0 flex-col gap-1 rounded-xl border border-brand-200/70 bg-white/90 px-5 py-4 shadow-sm backdrop-blur-sm sm:max-w-sm lg:w-auto">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-100 text-brand-700">
                                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m6.75-18v18m6.75-18v18M6 10.5h.008v.008H6V10.5zm0 3h.008v.008H6V13.5zm0 3h.008v.008H6V16.5z" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Companies') }}</p>
                                        <p class="truncate text-base font-semibold text-slate-900" title="{{ $current->name }}">{{ $current->name }}</p>
                                    </div>
                                </div>
                                <p class="text-xs text-slate-500">{{ strtoupper($current->country_code) }}</p>
                            </div>
                        @else
                            <div class="rounded-xl border border-amber-200/80 bg-amber-50/90 px-5 py-4 text-sm text-amber-950 shadow-sm sm:max-w-md">
                                <p class="font-medium">{{ __('Select a company first (Companies).') }}</p>
                                <a href="{{ route('companies.index') }}" wire:navigate class="mt-2 inline-flex text-sm font-medium text-brand-700 underline decoration-brand-300 underline-offset-2 transition hover:text-brand-800">
                                    {{ __('Companies') }} →
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <livewire:dashboard.stats />

            <div class="mt-8">
                <livewire:dashboard.payment-overview />
            </div>
        </div>
    </div>
</x-app-layout>
