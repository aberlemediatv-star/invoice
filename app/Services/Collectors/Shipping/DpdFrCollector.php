<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class DpdFrCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'dpd_fr';
    }

    protected function carrierLabel(): string
    {
        return 'DPD (France)';
    }

    protected function carrierCountry(): Country
    {
        return Country::FR;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.dpd.com/fr/fr/my-dpd/';
    }

    protected function billingPortalSeller(): string
    {
        return 'DPD France';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'dpd_fr_browser';
    }
}
