<?php

namespace App\Services\Collectors\TH;

/**
 * National Telecom (NT) — fixed, broadband, and mobile; successor to CAT/TOT consumer portals.
 */
class NtThailandCollector extends AbstractThailandTelecomCollector
{
    public function key(): string
    {
        return 'th_nt';
    }

    public function name(): string
    {
        return 'NT — National Telecom (Thailand)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.nt.co.th/en/personal/';
    }

    protected function billingPortalSeller(): string
    {
        return 'National Telecom';
    }
}
