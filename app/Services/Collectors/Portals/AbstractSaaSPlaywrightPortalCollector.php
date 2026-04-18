<?php

namespace App\Services\Collectors\Portals;

use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Concerns\CollectsPlaywrightPdfBillingPortal;

/**
 * SaaS vendor: Playwright login → billing / invoices area → PDF links.
 */
abstract class AbstractSaaSPlaywrightPortalCollector extends BaseCollector
{
    use CollectsPlaywrightPdfBillingPortal;

    protected function playwrightPdfBillingPortalKey(): string
    {
        return $this->key();
    }

    protected function billingPortalLoginUrl(): string
    {
        return $this->saasLoginUrl();
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return $this->saasPostLoginUrl();
    }

    protected function billingPortalSeller(): string
    {
        return $this->saasSeller();
    }

    protected function billingPortalCurrency(): string
    {
        return $this->saasCurrency();
    }

    protected function billingMetadataSource(): string
    {
        return $this->saasMetadataSource();
    }

    protected function billingPortalPdfSelector(): string
    {
        return 'a[href$=".pdf"], a[href*=".pdf"], a[href*="invoice"], a[href*="Invoice"], a[href*="billing"], a[href*="statement"], a[href*="receipt"], a[href*="download"], a[href*="Receipt"]';
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Saas;
    }

    /**
     * @return list<string>
     */
    public function requiredCredentialKeys(): array
    {
        return ['email', 'password'];
    }

    abstract protected function saasLoginUrl(): string;

    abstract protected function saasPostLoginUrl(): ?string;

    abstract protected function saasSeller(): string;

    abstract protected function saasCurrency(): string;

    abstract protected function saasMetadataSource(): string;
}
