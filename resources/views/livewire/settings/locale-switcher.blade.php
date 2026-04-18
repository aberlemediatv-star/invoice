<div class="inline-flex flex-wrap items-center justify-center gap-2" wire:key="locale-switcher-{{ $this->getId() }}">
    <span class="text-xs text-slate-500">{{ __('Language') }}</span>
    <select
        wire:model.live="locale"
        aria-label="{{ __('Language') }}"
        class="!mt-0 inline-block w-auto max-w-[min(100%,20rem)] rounded-lg border-slate-300 py-1.5 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"
    >
        <x-locale-select-options />
    </select>
</div>
