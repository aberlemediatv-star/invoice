<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class EurowingsCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'eurowings';
    }

    public function name(): string
    {
        return 'Eurowings';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.eurowings.com/de/flugbuchungen/meine-flugbuchungen.html';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return null;
    }

    protected function travelSeller(): string
    {
        return 'Eurowings GmbH';
    }

    protected function travelCurrency(): string
    {
        return 'EUR';
    }

    protected function travelMetadataSource(): string
    {
        return 'eurowings_browser';
    }
}
