<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class AnthropicCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'anthropic';
    }

    public function name(): string
    {
        return 'Anthropic (Claude)';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://console.anthropic.com/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://console.anthropic.com/settings/plans';
    }

    protected function saasSeller(): string
    {
        return 'Anthropic PBC';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'anthropic_browser';
    }
}
