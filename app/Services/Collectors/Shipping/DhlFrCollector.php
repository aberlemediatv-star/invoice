<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class DhlFrCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'dhl_fr';
    }

    protected function carrierLabel(): string
    {
        return 'DHL (France)';
    }

    protected function carrierCountry(): Country
    {
        return Country::FR;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.dhl.fr/fr/home/connexion.html';
    }

    protected function billingPortalSeller(): string
    {
        return 'DHL Express (France)';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'dhl_fr_browser';
    }
}
