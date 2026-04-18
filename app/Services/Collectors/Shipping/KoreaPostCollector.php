<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class KoreaPostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'korea_post';
    }

    protected function carrierLabel(): string
    {
        return 'Korea Post';
    }

    protected function carrierCountry(): Country
    {
        return Country::KR;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.epost.go.kr/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Korea Post';
    }

    protected function billingPortalCurrency(): string
    {
        return 'KRW';
    }

    protected function billingMetadataSource(): string
    {
        return 'korea_post_browser';
    }
}
