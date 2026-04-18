<div class="py-12">
    <div class="mx-auto max-w-2xl sm:px-6 lg:px-8">
        <div class="ui-card space-y-4 p-6">
            <h3 class="text-lg font-semibold text-slate-900">{{ __('Upload invoice file') }}</h3>
            <p class="text-sm text-slate-600">{{ __('PDF/XML files are hashed and checked for duplicates before import.') }}</p>
            <p class="text-xs text-slate-500">{{ __('PDF or XML (e-invoice), max 15 MB. If upload fails with a generic error, check server limits (PHP upload_max_filesize / post_max_size) and APP_URL.') }}</p>

            @if (! auth()->user()->current_company_id)
                <div class="ui-alert-warn">
                    {{ __('Select a company first (Companies).') }}
                </div>
            @endif

            @if (session('status'))
                <div class="ui-alert-success">{{ session('status') }}</div>
            @endif

            <form wire:submit="save" class="space-y-4">
                <div>
                    <x-input-label for="file" :value="__('Invoice file (PDF/XML)')" />
                    <input wire:model="file" id="file" type="file" accept=".pdf,.xml,application/pdf,text/xml,application/xml"
                           class="mt-1 block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-brand-800 hover:file:bg-brand-100" />
                    <div wire:loading wire:target="file" class="text-sm text-slate-500">{{ __('Uploading…') }}</div>
                    <x-input-error :messages="$errors->get('file')" class="mt-2" />
                </div>
                <x-primary-button type="submit" wire:loading.attr="disabled">{{ __('Import') }}</x-primary-button>
            </form>
        </div>
    </div>
</div>
