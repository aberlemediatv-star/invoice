<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class TaiwanPostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'taiwan_post';
    }

    protected function carrierLabel(): string
    {
        return 'Chunghwa Post (Taiwan)';
    }

    protected function carrierCountry(): Country
    {
        return Country::TW;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.post.gov.tw/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Chunghwa Post';
    }

    protected function billingPortalCurrency(): string
    {
        return 'TWD';
    }

    protected function billingMetadataSource(): string
    {
        return 'taiwan_post_browser';
    }
}
