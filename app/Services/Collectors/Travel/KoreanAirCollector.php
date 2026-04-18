<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class KoreanAirCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'korean_air';
    }

    public function name(): string
    {
        return 'Korean Air';
    }

    public function country(): Country
    {
        return Country::KR;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.koreanair.com/global/en/booking/login-page';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.koreanair.com/global/en/booking/booking-list';
    }

    protected function travelSeller(): string
    {
        return 'Korean Air Lines Co., Ltd.';
    }

    protected function travelCurrency(): string
    {
        return 'KRW';
    }

    protected function travelMetadataSource(): string
    {
        return 'korean_air_browser';
    }
}
