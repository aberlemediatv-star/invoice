<?php

namespace App\Services\Collectors\TH;

class AisThailandCollector extends AbstractThailandTelecomCollector
{
    public function key(): string
    {
        return 'th_ais';
    }

    public function name(): string
    {
        return 'AIS (Thailand)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.ais.th/en/personal/myais/';
    }

    protected function billingPortalSeller(): string
    {
        return 'AIS';
    }
}
