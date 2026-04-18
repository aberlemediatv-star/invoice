<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;

class MyobDriver extends AbstractUnimplementedFormAccountingDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Myob;
    }

    protected function oauthConfigKey(): string
    {
        return 'myob';
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'myob_push_id';
    }
}
