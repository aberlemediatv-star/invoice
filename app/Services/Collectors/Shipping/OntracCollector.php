<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class OntracCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'ontrac';
    }

    protected function carrierLabel(): string
    {
        return 'OnTrac';
    }

    protected function carrierCountry(): Country
    {
        return Country::US;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.ontrac.com/';
    }

    protected function billingPortalSeller(): string
    {
        return 'OnTrac';
    }

    protected function billingPortalCurrency(): string
    {
        return 'USD';
    }

    protected function billingMetadataSource(): string
    {
        return 'ontrac_browser';
    }
}
