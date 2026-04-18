<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Concerns\CollectsPlaywrightPdfBillingPortal;

class NetlifyCollector extends BaseCollector
{
    use CollectsPlaywrightPdfBillingPortal;

    public function key(): string
    {
        return 'netlify';
    }

    public function name(): string
    {
        return 'Netlify';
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
        return 'netlify';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://app.netlify.com/login';
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return 'https://app.netlify.com/user/settings/billing';
    }

    protected function billingPortalSeller(): string
    {
        return 'Netlify, Inc.';
    }

    protected function billingPortalCurrency(): string
    {
        return 'USD';
    }

    protected function billingMetadataSource(): string
    {
        return 'netlify_browser';
    }
}
