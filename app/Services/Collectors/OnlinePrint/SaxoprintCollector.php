<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class SaxoprintCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'saxoprint';
    }

    public function name(): string
    {
        return 'Saxoprint';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.saxoprint.de/de_DE/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.saxoprint.de/de_DE/account/orders';
    }

    protected function saasSeller(): string
    {
        return 'Saxoprint Limited';
    }

    protected function saasCurrency(): string
    {
        return 'EUR';
    }

    protected function saasMetadataSource(): string
    {
        return 'saxoprint_browser';
    }
}
