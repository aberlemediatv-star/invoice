<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

/**
 * Air France / KLM: gemeinsames Kundenkonto (z. B. airfrance.de).
 */
class AirFranceKlmCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'air_france_klm';
    }

    public function name(): string
    {
        return 'Air France–KLM';
    }

    public function country(): Country
    {
        return Country::FR;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.airfrance.de/login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.airfrance.de/account/order-management';
    }

    protected function travelSeller(): string
    {
        return 'Société Air France';
    }

    protected function travelCurrency(): string
    {
        return 'EUR';
    }

    protected function travelMetadataSource(): string
    {
        return 'air_france_klm_browser';
    }
}
