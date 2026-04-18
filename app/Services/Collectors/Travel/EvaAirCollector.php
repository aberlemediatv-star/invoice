<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class EvaAirCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'eva_air';
    }

    public function name(): string
    {
        return 'EVA Air';
    }

    public function country(): Country
    {
        return Country::TW;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.evaair.com/en-global/manage-booking/login/';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.evaair.com/en-global/manage-booking/trip-list/';
    }

    protected function travelSeller(): string
    {
        return 'EVA Airways Corporation';
    }

    protected function travelCurrency(): string
    {
        return 'TWD';
    }

    protected function travelMetadataSource(): string
    {
        return 'eva_air_browser';
    }
}
