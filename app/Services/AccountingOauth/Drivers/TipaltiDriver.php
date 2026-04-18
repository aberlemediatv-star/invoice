<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;

class TipaltiDriver extends AbstractUnimplementedFormAccountingDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Tipalti;
    }

    protected function oauthConfigKey(): string
    {
        return 'tipalti';
    }

    /**
     * @return array<string, mixed>
     */
    protected function cfg(): array
    {
        $c = parent::cfg();
        $b = rtrim((string) ($c['sso_base'] ?? 'https://sso.tipalti.com'), '/');
        $c['authorize_url'] = $b.'/connect/authorize';
        $c['token_url'] = $b.'/connect/token';

        return $c;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'tipalti_push_id';
    }
}
