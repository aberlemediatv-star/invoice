<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

/** Japan Airlines. */
class JalCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'jal';
    }

    public function name(): string
    {
        return 'Japan Airlines (JAL)';
    }

    public function country(): Country
    {
        return Country::JP;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.jal.co.jp/en/jlmb-login/';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.jal.co.jp/en/jlmb/';
    }

    protected function travelSeller(): string
    {
        return 'Japan Airlines Co., Ltd.';
    }

    protected function travelCurrency(): string
    {
        return 'JPY';
    }

    protected function travelMetadataSource(): string
    {
        return 'jal_browser';
    }
}
