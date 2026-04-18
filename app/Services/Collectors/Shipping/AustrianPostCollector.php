<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class AustrianPostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'austrian_post';
    }

    protected function carrierLabel(): string
    {
        return 'Österreichische Post';
    }

    protected function carrierCountry(): Country
    {
        return Country::AT;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.post.at/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Österreichische Post';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'austrian_post_browser';
    }
}
