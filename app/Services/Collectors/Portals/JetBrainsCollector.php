<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class JetBrainsCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'jetbrains';
    }

    public function name(): string
    {
        return 'JetBrains (Toolbox / licenses)';
    }

    public function country(): Country
    {
        return Country::CZ;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://account.jetbrains.com/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://account.jetbrains.com/licenses';
    }

    protected function saasSeller(): string
    {
        return 'JetBrains s.r.o.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'jetbrains_browser';
    }
}
