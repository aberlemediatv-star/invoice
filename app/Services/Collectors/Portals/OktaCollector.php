<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class OktaCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'okta';
    }

    public function name(): string
    {
        return 'Okta';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://login.okta.com/';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://admin.okta.com/admin/billing/current';
    }

    protected function saasSeller(): string
    {
        return 'Okta, Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'okta_browser';
    }
}
