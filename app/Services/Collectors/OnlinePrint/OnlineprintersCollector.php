<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class OnlineprintersCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'onlineprinters';
    }

    public function name(): string
    {
        return 'Onlineprinters';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.onlineprinters.de/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.onlineprinters.de/meinkonto/rechnungen';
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
        return 'onlineprinters_browser';
    }
}
