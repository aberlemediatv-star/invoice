<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class DhlUsCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'dhl_us';
    }

    protected function carrierLabel(): string
    {
        return 'DHL eCommerce (US)';
    }

    protected function carrierCountry(): Country
    {
        return Country::US;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.dhl.com/us-en/home/log-in.html';
    }

    protected function billingPortalSeller(): string
    {
        return 'DHL eCommerce';
    }

    protected function billingPortalCurrency(): string
    {
        return 'USD';
    }

    protected function billingMetadataSource(): string
    {
        return 'dhl_us_browser';
    }
}
