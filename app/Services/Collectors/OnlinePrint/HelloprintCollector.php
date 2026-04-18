<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class HelloprintCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'helloprint';
    }

    public function name(): string
    {
        return 'Helloprint';
    }

    public function country(): Country
    {
        return Country::NL;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.helloprint.com/de/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.helloprint.com/de/account/orders';
    }

    protected function saasSeller(): string
    {
        return 'Helloprint B.V.';
    }

    protected function saasCurrency(): string
    {
        return 'EUR';
    }

    protected function saasMetadataSource(): string
    {
        return 'helloprint_browser';
    }
}
