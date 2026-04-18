<?php

namespace App\Services\Collectors\Shipping\Concerns;

use App\Services\Collectors\Concerns\CollectsPlaywrightPdfBillingPortal;

/**
 * Parcel / post carriers: Playwright billing portal (see {@see CollectsPlaywrightPdfBillingPortal}).
 */
trait CollectsPlaywrightBillingPortal
{
    use CollectsPlaywrightPdfBillingPortal;

    abstract protected function carrierKey(): string;

    protected function playwrightPdfBillingPortalKey(): string
    {
        return $this->carrierKey();
    }
}
