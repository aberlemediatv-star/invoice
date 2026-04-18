<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class SingaporePostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'singapore_post';
    }

    protected function carrierLabel(): string
    {
        return 'Singapore Post (SingPost)';
    }

    protected function carrierCountry(): Country
    {
        return Country::SG;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.mypost.sg/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Singapore Post';
    }

    protected function billingPortalCurrency(): string
    {
        return 'SGD';
    }

    protected function billingMetadataSource(): string
    {
        return 'singapore_post_browser';
    }
}
