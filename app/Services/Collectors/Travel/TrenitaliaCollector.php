<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class TrenitaliaCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'trenitalia';
    }

    public function name(): string
    {
        return 'Trenitalia';
    }

    public function country(): Country
    {
        return Country::IT;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.lefrecce.it/CustomerArea/en/Login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.lefrecce.it/CustomerArea/en/YourBookings';
    }

    protected function travelSeller(): string
    {
        return 'Trenitalia S.p.A.';
    }

    protected function travelCurrency(): string
    {
        return 'EUR';
    }

    protected function travelMetadataSource(): string
    {
        return 'trenitalia_browser';
    }
}
