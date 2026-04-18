<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class PhilpostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'philpost';
    }

    protected function carrierLabel(): string
    {
        return 'PHLPost (Philippines)';
    }

    protected function carrierCountry(): Country
    {
        return Country::PH;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.phlpost.gov.ph/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Philippine Postal Corporation';
    }

    protected function billingPortalCurrency(): string
    {
        return 'PHP';
    }

    protected function billingMetadataSource(): string
    {
        return 'philpost_browser';
    }
}
