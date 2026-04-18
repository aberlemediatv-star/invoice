<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;

class QuadernoDriver extends AbstractUnimplementedFormAccountingDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Quaderno;
    }

    protected function oauthConfigKey(): string
    {
        return 'quaderno';
    }

    /**
     * @return array<string, mixed>
     */
    protected function cfg(): array
    {
        $c = parent::cfg();
        $b = rtrim((string) ($c['oauth_base'] ?? 'https://quadernoapp.com'), '/');
        $c['authorize_url'] = $b.'/oauth/authorize';
        $c['token_url'] = $b.'/oauth/token';

        return $c;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'quaderno_push_id';
    }
}
