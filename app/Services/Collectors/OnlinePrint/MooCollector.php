<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class MooCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'moo';
    }

    public function name(): string
    {
        return 'MOO';
    }

    public function country(): Country
    {
        return Country::UK;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.moo.com/uk/account/login.html';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.moo.com/uk/account/order-history.html';
    }

    protected function saasSeller(): string
    {
        return 'MOO Print Ltd';
    }

    protected function saasCurrency(): string
    {
        return 'GBP';
    }

    protected function saasMetadataSource(): string
    {
        return 'moo_browser';
    }
}
