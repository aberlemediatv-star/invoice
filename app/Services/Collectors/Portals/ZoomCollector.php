<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class ZoomCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'zoom';
    }

    public function name(): string
    {
        return 'Zoom';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://zoom.us/signin';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://zoom.us/account/billing#/history';
    }

    protected function saasSeller(): string
    {
        return 'Zoom Communications, Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'zoom_browser';
    }
}
