<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

/** České dráhy (Tschechien). */
class CeskeDrahyCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'ceske_drahy';
    }

    public function name(): string
    {
        return 'České dráhy';
    }

    public function country(): Country
    {
        return Country::CZ;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.cd.cz/en/default.htm';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.cd.cz/en/eshop/';
    }

    protected function travelSeller(): string
    {
        return 'České dráhy, a.s.';
    }

    protected function travelCurrency(): string
    {
        return 'CZK';
    }

    protected function travelMetadataSource(): string
    {
        return 'ceske_drahy_browser';
    }
}
