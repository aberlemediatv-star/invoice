<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

/** NS (Nederlandse Spoorwegen). */
class NsNederlandseSpoorwegenCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'ns_nl';
    }

    public function name(): string
    {
        return 'NS (Netherlands Railways)';
    }

    public function country(): Country
    {
        return Country::NL;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.ns.nl/en/my-ns/login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.ns.nl/en/my-ns/orders';
    }

    protected function travelSeller(): string
    {
        return 'Nederlandse Spoorwegen N.V.';
    }

    protected function travelCurrency(): string
    {
        return 'EUR';
    }

    protected function travelMetadataSource(): string
    {
        return 'ns_nl_browser';
    }
}
