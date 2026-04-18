<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class LufthansaCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'lufthansa';
    }

    public function name(): string
    {
        return 'Lufthansa';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.lufthansa.com/de/de/customer-login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.lufthansa.com/de/de/my-bookings';
    }

    protected function travelSeller(): string
    {
        return 'Deutsche Lufthansa AG';
    }

    protected function travelCurrency(): string
    {
        return 'EUR';
    }

    protected function travelMetadataSource(): string
    {
        return 'lufthansa_browser';
    }
}
