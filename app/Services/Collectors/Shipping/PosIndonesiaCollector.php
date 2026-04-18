<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class PosIndonesiaCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'pos_indonesia';
    }

    protected function carrierLabel(): string
    {
        return 'Pos Indonesia';
    }

    protected function carrierCountry(): Country
    {
        return Country::ID;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.posindonesia.co.id/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Pos Indonesia';
    }

    protected function billingPortalCurrency(): string
    {
        return 'IDR';
    }

    protected function billingMetadataSource(): string
    {
        return 'pos_indonesia_browser';
    }
}
