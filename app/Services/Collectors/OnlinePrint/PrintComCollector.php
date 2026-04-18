<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class PrintComCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'print_com';
    }

    public function name(): string
    {
        return 'print.com';
    }

    public function country(): Country
    {
        return Country::NL;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.print.com/en/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.print.com/en/account/orders';
    }

    protected function saasSeller(): string
    {
        return 'PRINT.COM B.V.';
    }

    protected function saasCurrency(): string
    {
        return 'EUR';
    }

    protected function saasMetadataSource(): string
    {
        return 'print_com_browser';
    }
}
