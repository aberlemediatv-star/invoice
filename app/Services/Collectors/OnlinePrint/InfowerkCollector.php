<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class InfowerkCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'infowerk';
    }

    public function name(): string
    {
        return 'Infowerk';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.infowerk.de/anmelden';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.infowerk.de/meinkonto/bestellungen';
    }

    protected function saasSeller(): string
    {
        return 'Infowerk AG';
    }

    protected function saasCurrency(): string
    {
        return 'EUR';
    }

    protected function saasMetadataSource(): string
    {
        return 'infowerk_browser';
    }
}
