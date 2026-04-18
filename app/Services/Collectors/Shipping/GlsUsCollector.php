<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class GlsUsCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'gls_us';
    }

    protected function carrierLabel(): string
    {
        return 'GLS (US)';
    }

    protected function carrierCountry(): Country
    {
        return Country::US;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://gls-us.com/';
    }

    protected function billingPortalSeller(): string
    {
        return 'GLS US';
    }

    protected function billingPortalCurrency(): string
    {
        return 'USD';
    }

    protected function billingMetadataSource(): string
    {
        return 'gls_us_browser';
    }
}
