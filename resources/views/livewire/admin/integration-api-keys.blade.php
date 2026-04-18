<div class="space-y-8">
    @if (session('status'))
        <div class="ui-alert-success">{{ session('status') }}</div>
    @endif

    <header>
        <h2 class="text-lg font-medium text-slate-900">{{ __('Admin: API keys') }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ __('Only administrators can access this page. Secrets are encrypted at rest. Leave a field empty and save to fall back to .env values.') }}</p>
    </header>

    <form wire:submit="save" class="space-y-10">
        @php $currentGroup = null @endphp
        @foreach($rows as $i => $row)
            @if($currentGroup !== $row['group'])
                @php $currentGroup = $row['group'] @endphp
                <div class="border-b border-slate-200 pb-2">
                    <h3 class="text-base font-semibold text-slate-900">{{ $row['group'] }}</h3>
                    @if(!empty($row['group_description']))
                        <p class="mt-1 text-sm text-slate-600">{{ $row['group_description'] }}</p>
                    @endif
                </div>
            @endif

            <div class="space-y-1">
                <x-input-label :for="'f'.$i" :value="$row['label']" />
                <input
                    id="f{{ $i }}"
                    wire:model="rows.{{ $i }}.value"
                    type="{{ $row['secret'] ? 'password' : 'text' }}"
                    autocomplete="off"
                    placeholder="{{ $row['secret'] && $row['has_stored'] ? __('Leave unchanged or clear to remove') : '' }}"
                    class="ui-input"
                />
                <p class="font-mono text-xs text-slate-500">{{ $row['key'] }}</p>
            </div>
        @endforeach

        <div class="flex justify-end">
            <x-primary-button type="submit" wire:loading.attr="disabled">
                {{ __('Save all') }}
            </x-primary-button>
        </div>
    </form>
</div>
