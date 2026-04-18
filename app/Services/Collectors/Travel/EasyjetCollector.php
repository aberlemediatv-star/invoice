<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class EasyjetCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'easyjet';
    }

    public function name(): string
    {
        return 'easyJet';
    }

    public function country(): Country
    {
        return Country::UK;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.easyjet.com/en/login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.easyjet.com/en/manage';
    }

    protected function travelSeller(): string
    {
        return 'easyJet Airline Company Limited';
    }

    protected function travelCurrency(): string
    {
        return 'GBP';
    }

    protected function travelMetadataSource(): string
    {
        return 'easyjet_browser';
    }
}
