<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class RenfeCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'renfe';
    }

    public function name(): string
    {
        return 'Renfe';
    }

    public function country(): Country
    {
        return Country::ES;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.renfe.com/EN/viajeros/mis_viajes.html';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return null;
    }

    protected function travelSeller(): string
    {
        return 'Renfe Operadora';
    }

    protected function travelCurrency(): string
    {
        return 'EUR';
    }

    protected function travelMetadataSource(): string
    {
        return 'renfe_browser';
    }
}
