<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

/** ANA (All Nippon Airways). */
class AnaCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'ana';
    }

    public function name(): string
    {
        return 'ANA (All Nippon Airways)';
    }

    public function country(): Country
    {
        return Country::JP;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.ana.co.jp/en/us/amc/reference/login/';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.ana.co.jp/en/us/';
    }

    protected function travelSeller(): string
    {
        return 'All Nippon Airways Co., Ltd.';
    }

    protected function travelCurrency(): string
    {
        return 'JPY';
    }

    protected function travelMetadataSource(): string
    {
        return 'ana_browser';
    }
}
