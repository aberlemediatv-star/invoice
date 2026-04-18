<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

/** SNCF Connect (Frankreich). */
class SncfConnectCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'sncf_connect';
    }

    public function name(): string
    {
        return 'SNCF Connect';
    }

    public function country(): Country
    {
        return Country::FR;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.sncf-connect.com/en-en/account/login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.sncf-connect.com/en-en/account/bookings';
    }

    protected function travelSeller(): string
    {
        return 'SNCF Voyageurs';
    }

    protected function travelCurrency(): string
    {
        return 'EUR';
    }

    protected function travelMetadataSource(): string
    {
        return 'sncf_connect_browser';
    }
}
