<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class LasershipCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'lasership';
    }

    protected function carrierLabel(): string
    {
        return 'LaserShip';
    }

    protected function carrierCountry(): Country
    {
        return Country::US;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.ontrac.com/';
    }

    protected function billingPortalSeller(): string
    {
        return 'LaserShip / OnTrac';
    }

    protected function billingPortalCurrency(): string
    {
        return 'USD';
    }

    protected function billingMetadataSource(): string
    {
        return 'lasership_browser';
    }
}
