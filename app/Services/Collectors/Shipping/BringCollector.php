<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class BringCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'bring';
    }

    protected function carrierLabel(): string
    {
        return 'Bring / Posten (Norway)';
    }

    protected function carrierCountry(): Country
    {
        return Country::NO;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.bring.no/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Bring';
    }

    protected function billingPortalCurrency(): string
    {
        return 'NOK';
    }

    protected function billingMetadataSource(): string
    {
        return 'bring_browser';
    }
}
