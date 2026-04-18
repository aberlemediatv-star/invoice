<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class AirIndiaCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'air_india';
    }

    public function name(): string
    {
        return 'Air India';
    }

    public function country(): Country
    {
        return Country::IN;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.airindia.com/in/en/web/guest/login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.airindia.com/in/en/manage-booking';
    }

    protected function travelSeller(): string
    {
        return 'Air India Limited';
    }

    protected function travelCurrency(): string
    {
        return 'INR';
    }

    protected function travelMetadataSource(): string
    {
        return 'air_india_browser';
    }
}
