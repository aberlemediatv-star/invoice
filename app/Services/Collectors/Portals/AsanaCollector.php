<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class AsanaCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'asana';
    }

    public function name(): string
    {
        return 'Asana';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://app.asana.com/-/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://app.asana.com/0/admin/billing';
    }

    protected function saasSeller(): string
    {
        return 'Asana, Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'asana_browser';
    }
}
