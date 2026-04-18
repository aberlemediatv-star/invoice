<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class HongkongPostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'hongkong_post';
    }

    protected function carrierLabel(): string
    {
        return 'Hongkong Post';
    }

    protected function carrierCountry(): Country
    {
        return Country::HK;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.hongkongpost.hk/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Hongkong Post';
    }

    protected function billingPortalCurrency(): string
    {
        return 'HKD';
    }

    protected function billingMetadataSource(): string
    {
        return 'hongkong_post_browser';
    }
}
