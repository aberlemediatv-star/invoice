<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class AustraliaPostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'australia_post';
    }

    protected function carrierLabel(): string
    {
        return 'Australia Post';
    }

    protected function carrierCountry(): Country
    {
        return Country::AU;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://auspost.com.au/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Australia Post';
    }

    protected function billingPortalCurrency(): string
    {
        return 'AUD';
    }

    protected function billingMetadataSource(): string
    {
        return 'australia_post_browser';
    }
}
