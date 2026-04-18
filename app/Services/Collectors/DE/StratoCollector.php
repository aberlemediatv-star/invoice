<?php

namespace App\Services\Collectors\DE;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Concerns\CollectsPlaywrightPdfBillingPortal;

/**
 * STRATO hosting: Playwright login at strato.de, then customer service (invoices / PDFs).
 */
class StratoCollector extends BaseCollector
{
    use CollectsPlaywrightPdfBillingPortal;

    public function key(): string
    {
        return 'strato_de';
    }

    public function name(): string
    {
        return 'STRATO';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Hosting;
    }

    /**
     * @return list<string>
     */
    public function requiredCredentialKeys(): array
    {
        return ['email', 'password'];
    }

    protected function playwrightPdfBillingPortalKey(): string
    {
        return 'strato_de';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.strato.de/login';
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return 'https://www.strato.de/apps/CustomerService#/skl';
    }

    protected function billingPortalSeller(): string
    {
        return 'STRATO AG';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'strato_de_browser';
    }
}
