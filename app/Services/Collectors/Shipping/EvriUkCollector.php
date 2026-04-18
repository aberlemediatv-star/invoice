<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class EvriUkCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'evri_uk';
    }

    protected function carrierLabel(): string
    {
        return 'Evri (Hermes UK)';
    }

    protected function carrierCountry(): Country
    {
        return Country::UK;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.evri.com/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Evri';
    }

    protected function billingPortalCurrency(): string
    {
        return 'GBP';
    }

    protected function billingMetadataSource(): string
    {
        return 'evri_uk_browser';
    }
}
