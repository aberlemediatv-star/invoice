<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class AnPostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'an_post';
    }

    protected function carrierLabel(): string
    {
        return 'An Post (Ireland)';
    }

    protected function carrierCountry(): Country
    {
        return Country::IE;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.anpost.com/';
    }

    protected function billingPortalSeller(): string
    {
        return 'An Post';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'an_post_browser';
    }
}
