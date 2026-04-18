<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

/** ÖBB (Österreichische Bundesbahnen). */
class OebbCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'oebb';
    }

    public function name(): string
    {
        return 'ÖBB';
    }

    public function country(): Country
    {
        return Country::AT;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://shop.oebb.at/en/ticket/login';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://shop.oebb.at/en/ticket/orders';
    }

    protected function travelSeller(): string
    {
        return 'Österreichische Bundesbahnen-Holding AG';
    }

    protected function travelCurrency(): string
    {
        return 'EUR';
    }

    protected function travelMetadataSource(): string
    {
        return 'oebb_browser';
    }
}
