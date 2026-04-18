<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class ThaiAirwaysCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'thai_airways';
    }

    public function name(): string
    {
        return 'Thai Airways';
    }

    public function country(): Country
    {
        return Country::TH;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.thaiairways.com/en_TH/member-account/login.page';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.thaiairways.com/en_TH/plan-your-trip/your-booking/index.page';
    }

    protected function travelSeller(): string
    {
        return 'Thai Airways International Public Company Limited';
    }

    protected function travelCurrency(): string
    {
        return 'THB';
    }

    protected function travelMetadataSource(): string
    {
        return 'thai_airways_browser';
    }
}
