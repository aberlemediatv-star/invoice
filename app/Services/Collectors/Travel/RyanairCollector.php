<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class RyanairCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'ryanair';
    }

    public function name(): string
    {
        return 'Ryanair';
    }

    public function country(): Country
    {
        return Country::IE;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.ryanair.com/de/de/login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.ryanair.com/de/de/travel-documents';
    }

    protected function travelSeller(): string
    {
        return 'Ryanair DAC';
    }

    protected function travelCurrency(): string
    {
        return 'EUR';
    }

    protected function travelMetadataSource(): string
    {
        return 'ryanair_browser';
    }
}
