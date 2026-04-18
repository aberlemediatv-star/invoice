<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class BitwardenCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'bitwarden';
    }

    public function name(): string
    {
        return 'Bitwarden';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://vault.bitwarden.com/#/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://vault.bitwarden.com/#/settings/billing';
    }

    protected function saasSeller(): string
    {
        return 'Bitwarden Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'bitwarden_browser';
    }
}
