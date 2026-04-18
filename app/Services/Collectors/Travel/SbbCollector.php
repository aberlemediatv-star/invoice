<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

/** SBB CFF FFS (Schweizerische Bundesbahnen). */
class SbbCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'sbb';
    }

    public function name(): string
    {
        return 'SBB (Swiss Federal Railways)';
    }

    public function country(): Country
    {
        return Country::CH;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.sbb.ch/en/buying/pages/tickets/daypass/daypass.xhtml';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.sbb.ch/en/buying/pages/online-services/online-ticketshop.xhtml';
    }

    protected function travelSeller(): string
    {
        return 'Schweizerische Bundesbahnen SBB';
    }

    protected function travelCurrency(): string
    {
        return 'CHF';
    }

    protected function travelMetadataSource(): string
    {
        return 'sbb_browser';
    }
}
