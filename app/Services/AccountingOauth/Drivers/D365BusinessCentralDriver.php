<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;

class D365BusinessCentralDriver extends AbstractUnimplementedFormAccountingDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::D365BusinessCentral;
    }

    protected function oauthConfigKey(): string
    {
        return 'd365_business_central';
    }

    /**
     * @return array<string, mixed>
     */
    protected function cfg(): array
    {
        $c = parent::cfg();
        $tenant = $c['azure_tenant'] ?? 'organizations';
        $c['authorize_url'] = 'https://login.microsoftonline.com/'.$tenant.'/oauth2/v2.0/authorize';
        $c['token_url'] = 'https://login.microsoftonline.com/'.$tenant.'/oauth2/v2.0/token';

        return $c;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'd365_business_central_push_id';
    }
}
