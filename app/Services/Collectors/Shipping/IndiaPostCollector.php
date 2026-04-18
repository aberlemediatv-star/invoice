<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class IndiaPostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'india_post';
    }

    protected function carrierLabel(): string
    {
        return 'India Post';
    }

    protected function carrierCountry(): Country
    {
        return Country::IN;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.indiapost.gov.in/';
    }

    protected function billingPortalSeller(): string
    {
        return 'India Post';
    }

    protected function billingPortalCurrency(): string
    {
        return 'INR';
    }

    protected function billingMetadataSource(): string
    {
        return 'india_post_browser';
    }
}
