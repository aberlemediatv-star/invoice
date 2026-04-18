<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class PosMalaysiaCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'pos_malaysia';
    }

    protected function carrierLabel(): string
    {
        return 'Pos Malaysia';
    }

    protected function carrierCountry(): Country
    {
        return Country::MY;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.pos.com.my/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Pos Malaysia';
    }

    protected function billingPortalCurrency(): string
    {
        return 'MYR';
    }

    protected function billingMetadataSource(): string
    {
        return 'pos_malaysia_browser';
    }
}
