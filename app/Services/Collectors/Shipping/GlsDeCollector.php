<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class GlsDeCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'gls_de';
    }

    protected function carrierLabel(): string
    {
        return 'GLS (Germany)';
    }

    protected function carrierCountry(): Country
    {
        return Country::DE;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://gls-one.de/gls-one/';
    }

    protected function billingPortalSeller(): string
    {
        return 'GLS Germany';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'gls_de_browser';
    }
}
