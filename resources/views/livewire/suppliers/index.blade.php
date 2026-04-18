<div class="py-12">
    <div class="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="ui-card border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <div class="ui-card space-y-4 p-6">
            <h3 class="text-lg font-semibold text-slate-900">{{ __('Add supplier') }}</h3>
            <form wire:submit="save" class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <div>
                    <x-input-label for="name" :value="__('Name')" />
                    <x-text-input wire:model="name" id="name" type="text" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="tax_id" :value="__('Tax ID')" />
                    <x-text-input wire:model="tax_id" id="tax_id" type="text" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="country_code" :value="__('Country')" />
                    <x-text-input wire:model="country_code" id="country_code" type="text" maxlength="2" class="mt-1 block w-full uppercase" placeholder="DE" />
                </div>
                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input wire:model="email" id="email" type="email" class="mt-1 block w-full" />
                </div>
                <div class="flex justify-end md:col-span-2 lg:col-span-3">
                    <x-primary-button type="submit">{{ __('Save') }}</x-primary-button>
                </div>
            </form>
        </div>

        <div class="ui-table-shell">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Tax ID') }}</th>
                        <th>{{ __('Country') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($suppliers as $s)
                        <tr>
                            <td class="!whitespace-normal">{{ $s->name }}</td>
                            <td>{{ $s->tax_id ?? '—' }}</td>
                            <td>{{ $s->country_code ?? '—' }}</td>
                            <td class="!whitespace-normal">{{ $s->email ?? '—' }}</td>
                            <td class="text-right">
                                <button type="button" wire:click="delete({{ $s->id }})" wire:confirm="{{ __('Delete this supplier?') }}"
                                        class="font-medium text-red-600 hover:text-red-800">{{ __('Delete') }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="!whitespace-normal text-slate-500">{{ __('No suppliers yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="border-t border-slate-200 bg-slate-50/50 px-6 py-4">{{ $suppliers->links() }}</div>
        </div>
    </div>
</div>
