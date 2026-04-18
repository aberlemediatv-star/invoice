<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class ZapierCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'zapier';
    }

    public function name(): string
    {
        return 'Zapier';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://zapier.com/app/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://zapier.com/app/billing/plans';
    }

    protected function saasSeller(): string
    {
        return 'Zapier Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'zapier_browser';
    }
}
