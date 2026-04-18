<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class AmericanAirlinesCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'american_airlines';
    }

    public function name(): string
    {
        return 'American Airlines';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.aa.com/loyalty/login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.aa.com/reservation/view/find-your-reservation';
    }

    protected function travelSeller(): string
    {
        return 'American Airlines, Inc.';
    }

    protected function travelCurrency(): string
    {
        return 'USD';
    }

    protected function travelMetadataSource(): string
    {
        return 'american_airlines_browser';
    }
}
