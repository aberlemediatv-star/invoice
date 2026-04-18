<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class DpdNlCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'dpd_nl';
    }

    protected function carrierLabel(): string
    {
        return 'DPD (Netherlands)';
    }

    protected function carrierCountry(): Country
    {
        return Country::NL;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.dpd.com/nl/nl/mijn-dpd/';
    }

    protected function billingPortalSeller(): string
    {
        return 'DPD Nederland';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'dpd_nl_browser';
    }
}
