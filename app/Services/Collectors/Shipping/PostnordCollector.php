<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class PostnordCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'postnord';
    }

    protected function carrierLabel(): string
    {
        return 'PostNord';
    }

    protected function carrierCountry(): Country
    {
        return Country::SE;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.postnord.se/';
    }

    protected function billingPortalSeller(): string
    {
        return 'PostNord';
    }

    protected function billingPortalCurrency(): string
    {
        return 'SEK';
    }

    protected function billingMetadataSource(): string
    {
        return 'postnord_browser';
    }
}
