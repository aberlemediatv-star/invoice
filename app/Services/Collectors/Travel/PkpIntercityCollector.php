<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

/** PKP Intercity (Polen). */
class PkpIntercityCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'pkp_intercity';
    }

    public function name(): string
    {
        return 'PKP Intercity';
    }

    public function country(): Country
    {
        return Country::PL;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://intercity.pl/en/site/login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://intercity.pl/en/site/my-account';
    }

    protected function travelSeller(): string
    {
        return 'PKP Intercity sp. z o.o.';
    }

    protected function travelCurrency(): string
    {
        return 'PLN';
    }

    protected function travelMetadataSource(): string
    {
        return 'pkp_intercity_browser';
    }
}
