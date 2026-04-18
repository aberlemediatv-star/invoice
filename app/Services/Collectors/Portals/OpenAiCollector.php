<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class OpenAiCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'openai';
    }

    public function name(): string
    {
        return 'OpenAI (ChatGPT / API billing)';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://platform.openai.com/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://platform.openai.com/settings/organization/billing/overview';
    }

    protected function saasSeller(): string
    {
        return 'OpenAI, LLC';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'openai_browser';
    }
}
