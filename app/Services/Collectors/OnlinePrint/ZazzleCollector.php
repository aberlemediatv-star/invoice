<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class ZazzleCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'zazzle';
    }

    public function name(): string
    {
        return 'Zazzle';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.zazzle.com/lgn/signin';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.zazzle.com/my/orders/history';
    }

    protected function saasSeller(): string
    {
        return 'Zazzle Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'zazzle_browser';
    }
}
