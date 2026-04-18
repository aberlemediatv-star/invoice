<?php

namespace App\Services\Collectors\TH;

class TrueThailandCollector extends AbstractThailandTelecomCollector
{
    public function key(): string
    {
        return 'th_true';
    }

    public function name(): string
    {
        return 'True (Thailand)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.true.th/en/';
    }

    protected function billingPortalSeller(): string
    {
        return 'True';
    }
}
