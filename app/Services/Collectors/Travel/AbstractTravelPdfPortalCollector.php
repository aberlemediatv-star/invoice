<?php

namespace App\Services\Collectors\Travel;

use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Concerns\CollectsPlaywrightPdfBillingPortal;

/**
 * Playwright login → travel account area → PDF / receipt links (airlines, rail, etc.).
 */
abstract class AbstractTravelPdfPortalCollector extends BaseCollector
{
    use CollectsPlaywrightPdfBillingPortal;

    protected function playwrightPdfBillingPortalKey(): string
    {
        return $this->key();
    }

    protected function billingPortalLoginUrl(): string
    {
        return $this->travelLoginUrl();
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return $this->travelPostLoginUrl();
    }

    protected function billingPortalSeller(): string
    {
        return $this->travelSeller();
    }

    protected function billingPortalCurrency(): string
    {
        return $this->travelCurrency();
    }

    protected function billingMetadataSource(): string
    {
        return $this->travelMetadataSource();
    }

    protected function billingPortalPdfSelector(): string
    {
        return 'a[href$=".pdf"], a[href*=".pdf"], a[href*="invoice"], a[href*="Invoice"], a[href*="rechnung"], a[href*="Rechnung"], a[href*="billing"], a[href*="statement"], a[href*="facture"], a[href*="receipt"], a[href*="download"], a[href*="ticket"], a[href*="Ticket"], a[href*="eTicket"]';
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Travel;
    }

    /**
     * @return list<string>
     */
    public function requiredCredentialKeys(): array
    {
        return ['email', 'password'];
    }

    abstract protected function travelLoginUrl(): string;

    abstract protected function travelPostLoginUrl(): ?string;

    abstract protected function travelSeller(): string;

    abstract protected function travelCurrency(): string;

    abstract protected function travelMetadataSource(): string;
}
