<?php

namespace App\Livewire\CloudImport;

use App\Models\CloudImportConnection;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Index extends Component
{
    public function render(): View
    {
        $companyId = auth()->user()->current_company_id;

        $providers = [];
        foreach (config('cloud_import.providers', []) as $key => $cfg) {
            $providers[$key] = [
                'label' => $cfg['label'] ?? $key,
                'configured' => (bool) config("cloud_import.client_ids.$key"),
            ];
        }

        return view('livewire.cloud-import.index', [
            'connections' => $companyId
                ? CloudImportConnection::query()->where('company_id', $companyId)->orderBy('provider')->get()
                : collect(),
            'providers' => $providers,
            'isAdmin' => auth()->user()?->hasAnyRole(['admin', 'super-admin']),
        ]);
    }
}
