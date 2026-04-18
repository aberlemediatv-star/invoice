<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Concerns\CollectsPlaywrightPdfBillingPortal;

class VercelCollector extends BaseCollector
{
    use CollectsPlaywrightPdfBillingPortal;

    public function key(): string
    {
        return 'vercel';
    }

    public function name(): string
    {
        return 'Vercel';
    }

    public function country(): Country
    {
        return Country::US;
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
        return 'vercel';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://vercel.com/login';
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return 'https://vercel.com/account/billing';
    }

    protected function billingPortalSeller(): string
    {
        return 'Vercel Inc.';
    }

    protected function billingPortalCurrency(): string
    {
        return 'USD';
    }

    protected function billingMetadataSource(): string
    {
        return 'vercel_browser';
    }
}
