<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;

class OdooDriver extends AbstractUnimplementedFormAccountingDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Odoo;
    }

    protected function oauthConfigKey(): string
    {
        return 'odoo';
    }

    public function appConfigured(): bool
    {
        $c = $this->cfg();

        return (bool) ($c['client_id'] ?? null) && (bool) ($c['client_secret'] ?? null)
            && ! empty($c['authorize_url']) && ! empty($c['token_url']);
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'odoo_push_id';
    }
}
