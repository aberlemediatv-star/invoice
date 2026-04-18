<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class ChronopostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'chronopost';
    }

    protected function carrierLabel(): string
    {
        return 'Chronopost';
    }

    protected function carrierCountry(): Country
    {
        return Country::FR;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.chronopost.fr/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Chronopost';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'chronopost_browser';
    }
}
