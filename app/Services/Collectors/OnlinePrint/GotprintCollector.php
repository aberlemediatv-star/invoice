<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class GotprintCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'gotprint';
    }

    public function name(): string
    {
        return 'GotPrint';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.gotprint.com/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.gotprint.com/myaccount/orderhistory';
    }

    protected function saasSeller(): string
    {
        return 'GotPrint.com, LLC';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'gotprint_browser';
    }
}
