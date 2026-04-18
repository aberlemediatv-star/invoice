<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class EurostarCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'eurostar';
    }

    public function name(): string
    {
        return 'Eurostar';
    }

    public function country(): Country
    {
        return Country::UK;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.eurostar.com/rw-en/login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.eurostar.com/rw-en/booking';
    }

    protected function travelSeller(): string
    {
        return 'Eurostar International Limited';
    }

    protected function travelCurrency(): string
    {
        return 'GBP';
    }

    protected function travelMetadataSource(): string
    {
        return 'eurostar_browser';
    }
}
