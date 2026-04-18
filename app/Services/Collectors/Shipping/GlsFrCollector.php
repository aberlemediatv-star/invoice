<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class GlsFrCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'gls_fr';
    }

    protected function carrierLabel(): string
    {
        return 'GLS (France)';
    }

    protected function carrierCountry(): Country
    {
        return Country::FR;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://gls-group.eu/FR/fr/';
    }

    protected function billingPortalSeller(): string
    {
        return 'GLS France';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'gls_fr_browser';
    }
}
