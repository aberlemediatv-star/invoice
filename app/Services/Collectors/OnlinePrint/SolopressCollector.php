<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class SolopressCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'solopress';
    }

    public function name(): string
    {
        return 'Solopress';
    }

    public function country(): Country
    {
        return Country::UK;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.solopress.com/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.solopress.com/account/orders';
    }

    protected function saasSeller(): string
    {
        return 'Solopress Limited';
    }

    protected function saasCurrency(): string
    {
        return 'GBP';
    }

    protected function saasMetadataSource(): string
    {
        return 'solopress_browser';
    }
}
