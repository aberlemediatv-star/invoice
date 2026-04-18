<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class ClickUpCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'clickup';
    }

    public function name(): string
    {
        return 'ClickUp';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://app.clickup.com/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://app.clickup.com/settings/billing';
    }

    protected function saasSeller(): string
    {
        return 'Mango Technologies, Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'clickup_browser';
    }
}
