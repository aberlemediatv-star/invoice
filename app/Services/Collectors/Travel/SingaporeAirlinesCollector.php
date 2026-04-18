<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class SingaporeAirlinesCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'singapore_airlines';
    }

    public function name(): string
    {
        return 'Singapore Airlines';
    }

    public function country(): Country
    {
        return Country::SG;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.singaporeair.com/en_UK/ppsclub-krisflyer/login/';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.singaporeair.com/en_UK/plan-book/your-booking/';
    }

    protected function travelSeller(): string
    {
        return 'Singapore Airlines Limited';
    }

    protected function travelCurrency(): string
    {
        return 'SGD';
    }

    protected function travelMetadataSource(): string
    {
        return 'singapore_airlines_browser';
    }
}
