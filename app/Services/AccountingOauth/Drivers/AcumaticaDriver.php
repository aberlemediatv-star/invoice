<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;

class AcumaticaDriver extends AbstractUnimplementedFormAccountingDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Acumatica;
    }

    protected function oauthConfigKey(): string
    {
        return 'acumatica';
    }

    /**
     * @return array<string, mixed>
     */
    protected function cfg(): array
    {
        $c = parent::cfg();
        $base = rtrim((string) ($c['identity_base'] ?? ''), '/');
        if ($base !== '') {
            $c['authorize_url'] = $base.'/connect/authorize';
            $c['token_url'] = $base.'/connect/token';
        }

        return $c;
    }

    public function appConfigured(): bool
    {
        $c = $this->cfg();

        return (bool) ($c['client_id'] ?? null) && (bool) ($c['client_secret'] ?? null)
            && ! empty($c['authorize_url']) && ! empty($c['token_url']);
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'acumatica_push_id';
    }
}
