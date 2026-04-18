<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class Print123Collector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'print123';
    }

    public function name(): string
    {
        return '123print';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.123print.com/account';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.123print.com/account/orders';
    }

    protected function saasSeller(): string
    {
        return '123Print LLC';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'print123_browser';
    }
}
