<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class HermesDeCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'hermes_de';
    }

    protected function carrierLabel(): string
    {
        return 'Hermes (Germany)';
    }

    protected function carrierCountry(): Country
    {
        return Country::DE;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.myhermes.de/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Hermes Germany GmbH';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'hermes_de_browser';
    }
}
