<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class TntCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'tnt';
    }

    protected function carrierLabel(): string
    {
        return 'TNT (FedEx)';
    }

    protected function carrierCountry(): Country
    {
        return Country::NL;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.tnt.com/';
    }

    protected function billingPortalSeller(): string
    {
        return 'TNT';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'tnt_browser';
    }
}
