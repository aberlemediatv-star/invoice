<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class ColissimoCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'colissimo';
    }

    protected function carrierLabel(): string
    {
        return 'Colissimo';
    }

    protected function carrierCountry(): Country
    {
        return Country::FR;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.colissimo.fr/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Colissimo';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'colissimo_browser';
    }
}
