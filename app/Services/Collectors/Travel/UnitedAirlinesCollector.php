<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class UnitedAirlinesCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'united';
    }

    public function name(): string
    {
        return 'United Airlines';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.united.com/ual/en/us/account/login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.united.com/en/us/my-trips';
    }

    protected function travelSeller(): string
    {
        return 'United Airlines, Inc.';
    }

    protected function travelCurrency(): string
    {
        return 'USD';
    }

    protected function travelMetadataSource(): string
    {
        return 'united_browser';
    }
}
