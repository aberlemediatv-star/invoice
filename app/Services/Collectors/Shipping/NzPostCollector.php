<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class NzPostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'nz_post';
    }

    protected function carrierLabel(): string
    {
        return 'NZ Post';
    }

    protected function carrierCountry(): Country
    {
        return Country::NZ;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.nzpost.co.nz/';
    }

    protected function billingPortalSeller(): string
    {
        return 'NZ Post';
    }

    protected function billingPortalCurrency(): string
    {
        return 'NZD';
    }

    protected function billingMetadataSource(): string
    {
        return 'nz_post_browser';
    }
}
