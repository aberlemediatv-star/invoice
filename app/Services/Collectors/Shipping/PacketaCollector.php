<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class PacketaCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'packeta';
    }

    protected function carrierLabel(): string
    {
        return 'Packeta / Zásilkovna';
    }

    protected function carrierCountry(): Country
    {
        return Country::CZ;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.zasilkovna.cz/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Packeta';
    }

    protected function billingPortalCurrency(): string
    {
        return 'CZK';
    }

    protected function billingMetadataSource(): string
    {
        return 'packeta_browser';
    }
}
