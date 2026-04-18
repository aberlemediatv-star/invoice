<div class="py-12">
    <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="ui-card border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <div class="ui-card p-6">
            <h3 class="mb-4 text-lg font-semibold text-slate-900">{{ __('Add customer') }}</h3>
            <form wire:submit="save" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <x-input-label for="name" :value="__('Name')" />
                    <x-text-input wire:model="name" id="name" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="tax_id" :value="__('VAT / Tax ID')" />
                    <x-text-input wire:model="tax_id" id="tax_id" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="country_code" :value="__('Country (ISO2)')" />
                    <x-text-input wire:model="country_code" id="country_code" class="mt-1 block w-full uppercase" maxlength="2" />
                </div>
                <div>
                    <x-input-label for="email" :value="__('E-mail')" />
                    <x-text-input wire:model="email" id="email" type="email" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="address_line1" :value="__('Address line 1')" />
                    <x-text-input wire:model="address_line1" id="address_line1" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="address_postal_code" :value="__('Postal code')" />
                    <x-text-input wire:model="address_postal_code" id="address_postal_code" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="address_city" :value="__('City')" />
                    <x-text-input wire:model="address_city" id="address_city" class="mt-1 block w-full" />
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <x-primary-button type="submit">{{ __('Save customer') }}</x-primary-button>
                </div>
            </form>
        </div>

        <div class="ui-table-shell">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('VAT / Tax ID') }}</th>
                        <th>{{ __('Country') }}</th>
                        <th>{{ __('City') }}</th>
                        <th>{{ __('E-mail') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($customers as $customer)
                        <tr wire:key="customer-{{ $customer->id }}">
                            <td>{{ $customer->name }}</td>
                            <td>{{ $customer->tax_id ?? '—' }}</td>
                            <td>{{ $customer->country_code ?? '—' }}</td>
                            <td>{{ $customer->address['city'] ?? '—' }}</td>
                            <td>{{ $customer->email ?? '—' }}</td>
                            <td>
                                <button type="button" wire:click="deleteCustomer({{ $customer->id }})" wire:confirm="{{ __('Delete this customer?') }}" class="text-xs text-red-600 hover:underline">{{ __('Delete') }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-slate-500">{{ __('No customers yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="border-t border-slate-200 bg-slate-50/50 px-6 py-4">{{ $customers->links() }}</div>
        </div>
    </div>
</div>
