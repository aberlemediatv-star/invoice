<?php

namespace App\Services\Collectors\TH;

/**
 * 3BB (Triple T Broadband) — fixed broadband (Jasmine International group).
 */
class ThreeBbThailandCollector extends AbstractThailandTelecomCollector
{
    public function key(): string
    {
        return 'th_3bb';
    }

    public function name(): string
    {
        return '3BB (Thailand)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.3bb.co.th/member/login';
    }

    protected function billingPortalSeller(): string
    {
        return '3BB';
    }
}
