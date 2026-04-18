<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class CondorCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'condor';
    }

    public function name(): string
    {
        return 'Condor';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.condor.com/eu/my-account/login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.condor.com/eu/my-account/bookings';
    }

    protected function travelSeller(): string
    {
        return 'Condor Flugdienst GmbH';
    }

    protected function travelCurrency(): string
    {
        return 'EUR';
    }

    protected function travelMetadataSource(): string
    {
        return 'condor_browser';
    }
}
