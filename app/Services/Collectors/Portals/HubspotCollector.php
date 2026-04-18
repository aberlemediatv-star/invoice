<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class HubspotCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'hubspot';
    }

    public function name(): string
    {
        return 'HubSpot';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://app.hubspot.com/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://app.hubspot.com/billing/overview';
    }

    protected function saasSeller(): string
    {
        return 'HubSpot, Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'hubspot_browser';
    }
}
