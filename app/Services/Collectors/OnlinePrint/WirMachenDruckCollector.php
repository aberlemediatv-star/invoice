<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class WirMachenDruckCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'wirmachendruck';
    }

    public function name(): string
    {
        return 'Wir machen druck';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.wirmachendruck.de/anmelden';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.wirmachendruck.de/kundenkonto/bestellungen';
    }

    protected function saasSeller(): string
    {
        return 'Onlineprinters GmbH';
    }

    protected function saasCurrency(): string
    {
        return 'EUR';
    }

    protected function saasMetadataSource(): string
    {
        return 'wirmachendruck_browser';
    }
}
