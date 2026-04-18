<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class JapanPostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'japan_post';
    }

    protected function carrierLabel(): string
    {
        return 'Japan Post';
    }

    protected function carrierCountry(): Country
    {
        return Country::JP;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.post.japanpost.jp/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Japan Post';
    }

    protected function billingPortalCurrency(): string
    {
        return 'JPY';
    }

    protected function billingMetadataSource(): string
    {
        return 'japan_post_browser';
    }
}
