@props([
    /** @var 'api-keys'|'translations' */
    'active' => null,
])

@if (auth()->user()?->hasAnyRole(['admin', 'super-admin']))
    <nav class="flex flex-wrap gap-2 border-b border-slate-200 pb-3" aria-label="{{ __('Administration') }}">
        <a
            href="{{ route('admin.integration-api-keys') }}"
            wire:navigate
            @class([
                'rounded-lg px-3 py-2 text-sm font-medium transition',
                'bg-brand-50 text-brand-900 ring-1 ring-brand-200' => $active === 'api-keys',
                'text-slate-600 hover:bg-slate-50' => $active !== 'api-keys',
            ])
        >
            {{ __('Admin: API keys') }}
        </a>
        <a
            href="{{ route('admin.translation-modules') }}"
            wire:navigate
            @class([
                'rounded-lg px-3 py-2 text-sm font-medium transition',
                'bg-brand-50 text-brand-900 ring-1 ring-brand-200' => $active === 'translations',
                'text-slate-600 hover:bg-slate-50' => $active !== 'translations',
            ])
        >
            {{ __('Languages & translations') }}
        </a>
        <a
            href="{{ route('integrations.index') }}"
            wire:navigate
            class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
        >
            {{ __('Integrations') }}
        </a>
    </nav>
@endif
