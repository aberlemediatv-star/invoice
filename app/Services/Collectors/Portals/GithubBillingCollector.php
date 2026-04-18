<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Concerns\CollectsPlaywrightPdfBillingPortal;

class GithubBillingCollector extends BaseCollector
{
    use CollectsPlaywrightPdfBillingPortal;

    public function key(): string
    {
        return 'github_billing';
    }

    public function name(): string
    {
        return 'GitHub';
    }

    public function country(): Country
    {
        return Country::US;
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

    protected function playwrightPdfBillingPortalKey(): string
    {
        return 'github_billing';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://github.com/login';
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return 'https://github.com/account/billing/history';
    }

    protected function billingPortalLoginUserSelectors(): string
    {
        return '#login_field, input[name="login"], input[name="email"], input[type="email"], #email';
    }

    protected function billingPortalLoginPasswordSelectors(): string
    {
        return '#password, input[name="password"], input[type="password"]';
    }

    protected function billingPortalLoginSubmitSelectors(): string
    {
        return 'input[type="submit"][name="commit"], button[type="submit"]';
    }

    protected function billingPortalSeller(): string
    {
        return 'GitHub, Inc.';
    }

    protected function billingPortalCurrency(): string
    {
        return 'USD';
    }

    protected function billingMetadataSource(): string
    {
        return 'github_browser';
    }
}
