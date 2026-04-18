<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class RoyalMailCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'royal_mail';
    }

    protected function carrierLabel(): string
    {
        return 'Royal Mail';
    }

    protected function carrierCountry(): Country
    {
        return Country::UK;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.royalmail.com/login';
    }

    protected function billingPortalSeller(): string
    {
        return 'Royal Mail Group Ltd';
    }

    protected function billingPortalCurrency(): string
    {
        return 'GBP';
    }

    protected function billingMetadataSource(): string
    {
        return 'royal_mail_browser';
    }
}
