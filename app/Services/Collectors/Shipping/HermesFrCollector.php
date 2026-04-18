<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class HermesFrCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'hermes_fr';
    }

    protected function carrierLabel(): string
    {
        return 'Hermes (France)';
    }

    protected function carrierCountry(): Country
    {
        return Country::FR;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.myhermes.fr/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Hermes France';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'hermes_fr_browser';
    }
}
