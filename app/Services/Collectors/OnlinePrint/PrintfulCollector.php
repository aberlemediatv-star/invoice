<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class PrintfulCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'printful';
    }

    public function name(): string
    {
        return 'Printful';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.printful.com/auth/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.printful.com/dashboard/billing';
    }

    protected function saasSeller(): string
    {
        return 'Printful Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'printful_browser';
    }
}
