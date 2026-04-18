<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class DhlNlCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'dhl_nl';
    }

    protected function carrierLabel(): string
    {
        return 'DHL (Netherlands)';
    }

    protected function carrierCountry(): Country
    {
        return Country::NL;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.dhl.nl/nl/home/log-in.html';
    }

    protected function billingPortalSeller(): string
    {
        return 'DHL Express (Netherlands)';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'dhl_nl_browser';
    }
}
