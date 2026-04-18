<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;

class InvoicedDriver extends AbstractUnimplementedFormAccountingDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Invoiced;
    }

    protected function oauthConfigKey(): string
    {
        return 'invoiced';
    }

    /**
     * @return array<string, mixed>
     */
    protected function cfg(): array
    {
        $c = parent::cfg();
        $b = rtrim((string) ($c['oauth_base'] ?? 'https://invoiced.com'), '/');
        $c['authorize_url'] = $b.'/oauth/authorize';
        $c['token_url'] = $b.'/oauth/access_token';

        return $c;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'invoiced_push_id';
    }
}
