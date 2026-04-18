<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class PostnlCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'postnl';
    }

    protected function carrierLabel(): string
    {
        return 'PostNL';
    }

    protected function carrierCountry(): Country
    {
        return Country::NL;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.postnl.nl/';
    }

    protected function billingPortalSeller(): string
    {
        return 'PostNL N.V.';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'postnl_browser';
    }
}
