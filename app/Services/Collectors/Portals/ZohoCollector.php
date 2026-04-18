<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

/** Zoho (CRM, Books, Mail, etc.). */
class ZohoCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'zoho';
    }

    public function name(): string
    {
        return 'Zoho';
    }

    public function country(): Country
    {
        return Country::IN;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://accounts.zoho.com/signin';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://subscriptions.zoho.com';
    }

    protected function saasSeller(): string
    {
        return 'Zoho Corporation Pvt. Ltd.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'zoho_browser';
    }
}
