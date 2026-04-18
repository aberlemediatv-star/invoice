<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class LaPosteCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'la_poste';
    }

    protected function carrierLabel(): string
    {
        return 'La Poste';
    }

    protected function carrierCountry(): Country
    {
        return Country::FR;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.laposte.fr/';
    }

    protected function billingPortalSeller(): string
    {
        return 'La Poste';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'la_poste_browser';
    }
}
