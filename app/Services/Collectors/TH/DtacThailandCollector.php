<?php

namespace App\Services\Collectors\TH;

/**
 * dtac (Total Access Communication) — customer self-care; brand continues under True Corp.
 */
class DtacThailandCollector extends AbstractThailandTelecomCollector
{
    public function key(): string
    {
        return 'th_dtac';
    }

    public function name(): string
    {
        return 'dtac (Thailand)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.dtac.co.th/en/personal/';
    }

    protected function billingPortalSeller(): string
    {
        return 'dtac';
    }
}
