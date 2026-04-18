<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class JetBlueCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'jetblue';
    }

    public function name(): string
    {
        return 'JetBlue';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.jetblue.com/login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.jetblue.com/manage-flights';
    }

    protected function travelSeller(): string
    {
        return 'JetBlue Airways Corporation';
    }

    protected function travelCurrency(): string
    {
        return 'USD';
    }

    protected function travelMetadataSource(): string
    {
        return 'jetblue_browser';
    }
}
