<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class ChinaPostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'china_post';
    }

    protected function carrierLabel(): string
    {
        return 'China Post';
    }

    protected function carrierCountry(): Country
    {
        return Country::CN;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.chinapost.com.cn/';
    }

    protected function billingPortalSeller(): string
    {
        return 'China Post';
    }

    protected function billingPortalCurrency(): string
    {
        return 'CNY';
    }

    protected function billingMetadataSource(): string
    {
        return 'china_post_browser';
    }
}
