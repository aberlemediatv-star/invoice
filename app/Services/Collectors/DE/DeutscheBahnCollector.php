<?php

namespace App\Services\Collectors\DE;

use App\Enums\Country;
use App\Services\Collectors\Travel\AbstractTravelPdfPortalCollector;

/**
 * DB Kundenkonto (E-Mail oder Kundennummer im Feld „email“ speicherbar).
 */
class DeutscheBahnCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'deutsche_bahn';
    }

    public function name(): string
    {
        return 'Deutsche Bahn';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    protected function billingPortalLoginUserSelectors(): string
    {
        return 'input#username, input[name="username"], input[type="email"], input[name="email"], #email';
    }

    protected function travelLoginUrl(): string
    {
        return 'https://accounts.bahn.de/auth';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.bahn.de/buchung/mb/meine-reisen';
    }

    protected function travelSeller(): string
    {
        return 'Deutsche Bahn AG';
    }

    protected function travelCurrency(): string
    {
        return 'EUR';
    }

    protected function travelMetadataSource(): string
    {
        return 'deutsche_bahn_browser';
    }
}
