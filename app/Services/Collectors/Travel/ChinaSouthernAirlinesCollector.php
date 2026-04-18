<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class ChinaSouthernAirlinesCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'china_southern';
    }

    public function name(): string
    {
        return 'China Southern Airlines';
    }

    public function country(): Country
    {
        return Country::CN;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.csair.com/en/tourguide/login_guide/';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.csair.com/en/tourguide/booking_manage/';
    }

    protected function travelSeller(): string
    {
        return 'China Southern Airlines Company Limited';
    }

    protected function travelCurrency(): string
    {
        return 'CNY';
    }

    protected function travelMetadataSource(): string
    {
        return 'china_southern_browser';
    }
}
