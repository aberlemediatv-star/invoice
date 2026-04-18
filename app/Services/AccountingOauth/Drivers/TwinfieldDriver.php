<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;

class TwinfieldDriver extends AbstractUnimplementedFormAccountingDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Twinfield;
    }

    protected function oauthConfigKey(): string
    {
        return 'twinfield';
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'twinfield_push_id';
    }
}
