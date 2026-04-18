<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class CalendlyCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'calendly';
    }

    public function name(): string
    {
        return 'Calendly';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://calendly.com/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://calendly.com/app/admin/billing';
    }

    protected function saasSeller(): string
    {
        return 'Calendly, LLC';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'calendly_browser';
    }
}
