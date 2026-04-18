<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

/** Make (formerly Integromat). */
class MakeComCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'make_com';
    }

    public function name(): string
    {
        return 'Make';
    }

    public function country(): Country
    {
        return Country::INTL;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.make.com/en/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.make.com/en/user/billing';
    }

    protected function saasSeller(): string
    {
        return 'Make';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'make_com_browser';
    }
}
