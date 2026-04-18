<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class PixartprintingCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'pixartprinting';
    }

    public function name(): string
    {
        return 'Pixartprinting';
    }

    public function country(): Country
    {
        return Country::IT;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.pixartprinting.de/default/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.pixartprinting.de/default/account/orders';
    }

    protected function saasSeller(): string
    {
        return 'Pixartprinting S.r.l.';
    }

    protected function saasCurrency(): string
    {
        return 'EUR';
    }

    protected function saasMetadataSource(): string
    {
        return 'pixartprinting_browser';
    }
}
