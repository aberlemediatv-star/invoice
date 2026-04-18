<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class BpostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'bpost';
    }

    protected function carrierLabel(): string
    {
        return 'bpost (Belgium)';
    }

    protected function carrierCountry(): Country
    {
        return Country::BE;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://parcel.bpost.be/';
    }

    protected function billingPortalSeller(): string
    {
        return 'bpost';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'bpost_browser';
    }
}
