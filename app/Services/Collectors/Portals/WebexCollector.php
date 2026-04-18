<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class WebexCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'webex';
    }

    public function name(): string
    {
        return 'Webex (Cisco)';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://signin.webex.com/signin';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://admin.webex.com/billing';
    }

    protected function saasSeller(): string
    {
        return 'Cisco Systems, Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'webex_browser';
    }
}
