<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class CanadaPostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'canada_post';
    }

    protected function carrierLabel(): string
    {
        return 'Canada Post';
    }

    protected function carrierCountry(): Country
    {
        return Country::CA;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.canadapost-postescanada.ca/cpc/en/business.page';
    }

    protected function billingPortalSeller(): string
    {
        return 'Canada Post Corporation';
    }

    protected function billingPortalCurrency(): string
    {
        return 'CAD';
    }

    protected function billingMetadataSource(): string
    {
        return 'canada_post_browser';
    }
}
