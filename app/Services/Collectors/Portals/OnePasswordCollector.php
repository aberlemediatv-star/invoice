<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class OnePasswordCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'onepassword';
    }

    public function name(): string
    {
        return '1Password';
    }

    public function country(): Country
    {
        return Country::CA;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://start.1password.com/sign-in';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://start.1password.com/billing';
    }

    protected function saasSeller(): string
    {
        return 'AgileBits Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'onepassword_browser';
    }
}
