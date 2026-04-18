<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $token_name = '';
    public string $plain_text_token = '';
    public ?int $deletingTokenId = null;

    public function createToken(): void
    {
        $this->validate([
            'token_name' => ['required', 'string', 'max:255'],
        ]);

        $token = Auth::user()->createToken($this->token_name);
        $this->plain_text_token = $token->plainTextToken;
        $this->token_name = '';
        $this->dispatch('token-created');
    }

    public function confirmDeleteToken(int $id): void
    {
        $this->deletingTokenId = $id;
        $this->dispatch('open-modal', 'confirm-token-deletion');
    }

    public function deleteToken(): void
    {
        if ($this->deletingTokenId) {
            Auth::user()->tokens()->where('id', $this->deletingTokenId)->delete();
            $this->deletingTokenId = null;
        }
        $this->dispatch('close-modal', 'confirm-token-deletion');
        $this->dispatch('token-deleted');
    }

    public function getTokensProperty()
    {
        return Auth::user()->tokens()->orderByDesc('created_at')->get();
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-semibold text-slate-900">{{ __('API Tokens') }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ __('Create and manage API tokens for external applications.') }}</p>
    </header>

    <form wire:submit="createToken" class="mt-6 space-y-6">
        <div>
            <x-input-label for="token_name" :value="__('Token Name')" />
            <x-text-input wire:model="token_name" id="token_name" name="token_name" type="text" class="mt-1 block w-full max-w-xs" placeholder="{{ __('e.g. CLI tool') }}" />
            <x-input-error class="mt-2" :messages="$errors->get('token_name')" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Create Token') }}</x-primary-button>
        </div>
    </form>

    @if($plain_text_token)
        <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 p-4">
            <p class="text-sm font-medium text-emerald-800">{{ __('Your new API token:') }}</p>
            <code class="mt-1 block break-all rounded bg-white px-3 py-2 text-sm text-slate-800 ring-1 ring-slate-200">{{ $plain_text_token }}</code>
            <p class="mt-2 text-xs text-emerald-700">{{ __('Copy this token now. It will not be shown again.') }}</p>
        </div>
    @endif

    @if($this->tokens->isNotEmpty())
        <div class="mt-6">
            <h3 class="text-sm font-medium text-slate-700">{{ __('Existing Tokens') }}</h3>

            <div class="mt-3 divide-y divide-slate-100 rounded-lg border border-slate-200">
                @foreach ($this->tokens as $token)
                    <div class="flex items-center justify-between px-4 py-3">
                        <div>
                            <span class="text-sm font-medium text-slate-800">{{ $token->name }}</span>
                            <span class="ml-2 text-xs text-slate-500">
                                {{ __('Created') }} {{ $token->created_at->diffForHumans() }}
                            </span>
                            @if($token->last_used_at)
                                <span class="ml-2 text-xs text-slate-400">
                                    · {{ __('Last used') }} {{ $token->last_used_at->diffForHumans() }}
                                </span>
                            @endif
                        </div>
                        <button wire:click="confirmDeleteToken({{ $token->id }})" class="text-sm text-red-600 hover:text-red-800">
                            {{ __('Revoke') }}
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <x-modal name="confirm-token-deletion" focusable>
        <div class="p-6">
            <h2 class="text-lg font-semibold text-slate-900">{{ __('Revoke Token') }}</h2>
            <p class="mt-1 text-sm text-slate-600">{{ __('Are you sure you want to revoke this API token? Applications using it will no longer be able to authenticate.') }}</p>
            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                <x-danger-button wire:click="deleteToken" class="ms-3">{{ __('Revoke') }}</x-danger-button>
            </div>
        </div>
    </x-modal>
</section>
