<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class YodelCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'yodel';
    }

    protected function carrierLabel(): string
    {
        return 'Yodel';
    }

    protected function carrierCountry(): Country
    {
        return Country::UK;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.yodel.co.uk/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Yodel Delivery Network';
    }

    protected function billingPortalCurrency(): string
    {
        return 'GBP';
    }

    protected function billingMetadataSource(): string
    {
        return 'yodel_browser';
    }
}
