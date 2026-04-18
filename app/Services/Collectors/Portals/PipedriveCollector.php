<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class PipedriveCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'pipedrive';
    }

    public function name(): string
    {
        return 'Pipedrive';
    }

    public function country(): Country
    {
        return Country::INTL;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://app.pipedrive.com/auth/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://app.pipedrive.com/settings/billing';
    }

    protected function saasSeller(): string
    {
        return 'Pipedrive';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'pipedrive_browser';
    }
}
