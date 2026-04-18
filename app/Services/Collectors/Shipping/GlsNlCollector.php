<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class GlsNlCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'gls_nl';
    }

    protected function carrierLabel(): string
    {
        return 'GLS (Netherlands)';
    }

    protected function carrierCountry(): Country
    {
        return Country::NL;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://gls.nl/nl/';
    }

    protected function billingPortalSeller(): string
    {
        return 'GLS Netherlands';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'gls_nl_browser';
    }
}
