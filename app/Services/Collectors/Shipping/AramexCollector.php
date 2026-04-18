<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class AramexCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'aramex';
    }

    protected function carrierLabel(): string
    {
        return 'Aramex';
    }

    protected function carrierCountry(): Country
    {
        return Country::AE;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.aramex.com/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Aramex';
    }

    protected function billingPortalCurrency(): string
    {
        return 'AED';
    }

    protected function billingMetadataSource(): string
    {
        return 'aramex_browser';
    }
}
