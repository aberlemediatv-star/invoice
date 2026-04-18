<?php

namespace App\Services\Collectors\Travel;

use App\Enums\Country;

class CathayPacificCollector extends AbstractTravelPdfPortalCollector
{
    public function key(): string
    {
        return 'cathay_pacific';
    }

    public function name(): string
    {
        return 'Cathay Pacific';
    }

    public function country(): Country
    {
        return Country::HK;
    }

    protected function travelLoginUrl(): string
    {
        return 'https://www.cathaypacific.com/cx/en_HK/login.html';
    }

    protected function travelPostLoginUrl(): ?string
    {
        return 'https://www.cathaypacific.com/cx/en_HK/manage-booking.html';
    }

    protected function travelSeller(): string
    {
        return 'Cathay Pacific Airways Limited';
    }

    protected function travelCurrency(): string
    {
        return 'HKD';
    }

    protected function travelMetadataSource(): string
    {
        return 'cathay_pacific_browser';
    }
}
