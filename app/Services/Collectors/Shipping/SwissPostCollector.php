<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class SwissPostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'swiss_post';
    }

    protected function carrierLabel(): string
    {
        return 'Swiss Post';
    }

    protected function carrierCountry(): Country
    {
        return Country::CH;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.post.ch/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Die Schweizerische Post';
    }

    protected function billingPortalCurrency(): string
    {
        return 'CHF';
    }

    protected function billingMetadataSource(): string
    {
        return 'swiss_post_browser';
    }
}
