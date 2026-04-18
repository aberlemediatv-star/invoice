<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Concerns\CollectsPlaywrightPdfBillingPortal;

class LinodeCollector extends BaseCollector
{
    use CollectsPlaywrightPdfBillingPortal;

    public function key(): string
    {
        return 'linode';
    }

    public function name(): string
    {
        return 'Linode (Akamai Connected Cloud)';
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
        return 'linode';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://login.linode.com/login';
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return 'https://cloud.linode.com/account/billing';
    }

    protected function billingPortalSeller(): string
    {
        return 'Akamai Technologies, Inc.';
    }

    protected function billingPortalCurrency(): string
    {
        return 'USD';
    }

    protected function billingMetadataSource(): string
    {
        return 'linode_browser';
    }
}
