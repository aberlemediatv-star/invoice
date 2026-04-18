<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class LinearCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'linear';
    }

    public function name(): string
    {
        return 'Linear';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://linear.app/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://linear.app/settings/billing';
    }

    protected function saasSeller(): string
    {
        return 'Linear Orbit, Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'linear_browser';
    }
}
