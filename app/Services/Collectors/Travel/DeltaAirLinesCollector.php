<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class DeltaAirLinesCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'delta';
    }

    public function name(): string
    {
        return 'Delta Air Lines';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.delta.com/login/';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.delta.com/mytrips/';
    }

    protected function travelSeller(): string
    {
        return 'Delta Air Lines, Inc.';
    }

    protected function travelCurrency(): string
    {
        return 'USD';
    }

    protected function travelMetadataSource(): string
    {
        return 'delta_browser';
    }
}
