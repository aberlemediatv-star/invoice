<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class RingCentralCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'ringcentral';
    }

    public function name(): string
    {
        return 'RingCentral';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://service.ringcentral.com/';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://service.ringcentral.com/billing/history/invoices';
    }

    protected function saasSeller(): string
    {
        return 'RingCentral, Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'ringcentral_browser';
    }
}
