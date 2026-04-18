<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class SwissIntlCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'swiss';
    }

    public function name(): string
    {
        return 'SWISS';
    }

    public function country(): Country
    {
        return Country::CH;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.swiss.com/ch/en/customer-login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.swiss.com/ch/en/booking-list';
    }

    protected function travelSeller(): string
    {
        return 'Swiss International Air Lines AG';
    }

    protected function travelCurrency(): string
    {
        return 'CHF';
    }

    protected function travelMetadataSource(): string
    {
        return 'swiss_browser';
    }
}
