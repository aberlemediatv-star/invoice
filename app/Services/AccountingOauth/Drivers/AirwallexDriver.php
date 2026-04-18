<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;

class AirwallexDriver extends AbstractUnimplementedFormAccountingDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Airwallex;
    }

    protected function oauthConfigKey(): string
    {
        return 'airwallex';
    }

    /**
     * @return array<string, mixed>
     */
    protected function cfg(): array
    {
        $c = parent::cfg();
        $b = rtrim((string) ($c['oauth_base'] ?? 'https://www.airwallex.com'), '/');
        $c['authorize_url'] = $b.'/oauth/authorize';
        $c['token_url'] = $b.'/oauth/token';

        return $c;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'airwallex_push_id';
    }
}
