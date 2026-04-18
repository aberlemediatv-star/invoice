<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class VietnamPostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'vietnam_post';
    }

    protected function carrierLabel(): string
    {
        return 'Vietnam Post';
    }

    protected function carrierCountry(): Country
    {
        return Country::VN;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.post.vn/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Vietnam Post';
    }

    protected function billingPortalCurrency(): string
    {
        return 'VND';
    }

    protected function billingMetadataSource(): string
    {
        return 'vietnam_post_browser';
    }
}
