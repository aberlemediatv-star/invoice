<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class FlyeralarmCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'flyeralarm';
    }

    public function name(): string
    {
        return 'Flyeralarm';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.flyeralarm.com/de/anmelden';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.flyeralarm.com/de/meinkonto/bestellungen';
    }

    protected function saasSeller(): string
    {
        return 'Flyeralarm GmbH';
    }

    protected function saasCurrency(): string
    {
        return 'EUR';
    }

    protected function saasMetadataSource(): string
    {
        return 'flyeralarm_browser';
    }
}
