<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class DpdDeCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'dpd_de';
    }

    protected function carrierLabel(): string
    {
        return 'DPD (Germany)';
    }

    protected function carrierCountry(): Country
    {
        return Country::DE;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.dpd.com/de/de/mydpd/';
    }

    protected function billingPortalSeller(): string
    {
        return 'DPD Deutschland GmbH';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'dpd_de_browser';
    }
}
