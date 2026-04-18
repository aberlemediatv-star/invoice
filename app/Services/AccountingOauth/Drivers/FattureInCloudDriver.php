<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;

class FattureInCloudDriver extends AbstractUnimplementedFormAccountingDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::FattureInCloud;
    }

    protected function oauthConfigKey(): string
    {
        return 'fatture_in_cloud';
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'fatture_in_cloud_push_id';
    }
}
