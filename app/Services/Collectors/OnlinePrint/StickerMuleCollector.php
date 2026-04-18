<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class StickerMuleCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'stickermule';
    }

    public function name(): string
    {
        return 'Sticker Mule';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.stickermule.com/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.stickermule.com/orders';
    }

    protected function saasSeller(): string
    {
        return 'Sticker Mule';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'stickermule_browser';
    }
}
