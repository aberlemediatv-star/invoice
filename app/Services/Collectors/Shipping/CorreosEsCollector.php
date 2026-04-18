<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class CorreosEsCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'correos_es';
    }

    protected function carrierLabel(): string
    {
        return 'Correos (Spain)';
    }

    protected function carrierCountry(): Country
    {
        return Country::ES;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.correos.es/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Correos';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'correos_es_browser';
    }
}
