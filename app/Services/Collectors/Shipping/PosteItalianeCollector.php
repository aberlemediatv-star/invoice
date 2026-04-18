<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class PosteItalianeCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'poste_italiane';
    }

    protected function carrierLabel(): string
    {
        return 'Poste Italiane';
    }

    protected function carrierCountry(): Country
    {
        return Country::IT;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.poste.it/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Poste Italiane';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'poste_italiane_browser';
    }
}
