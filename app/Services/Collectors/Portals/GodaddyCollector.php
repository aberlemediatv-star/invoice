<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Concerns\CollectsPlaywrightPdfBillingPortal;

class GodaddyCollector extends BaseCollector
{
    use CollectsPlaywrightPdfBillingPortal;

    public function key(): string
    {
        return 'godaddy';
    }

    public function name(): string
    {
        return 'GoDaddy';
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
        return 'godaddy';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://sso.godaddy.com/login';
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return 'https://account.godaddy.com/subscriptions';
    }

    protected function billingPortalSeller(): string
    {
        return 'GoDaddy.com, LLC';
    }

    protected function billingPortalCurrency(): string
    {
        return 'USD';
    }

    protected function billingMetadataSource(): string
    {
        return 'godaddy_browser';
    }
}
