<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class SouthwestAirlinesCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'southwest';
    }

    public function name(): string
    {
        return 'Southwest Airlines';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.southwest.com/air/booking/';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.southwest.com/air/manage-reservation/';
    }

    protected function travelSeller(): string
    {
        return 'Southwest Airlines Co.';
    }

    protected function travelCurrency(): string
    {
        return 'USD';
    }

    protected function travelMetadataSource(): string
    {
        return 'southwest_browser';
    }
}
