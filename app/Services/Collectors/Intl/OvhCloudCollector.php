<?php

namespace App\Services\Collectors\Intl;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Concerns\CollectsPlaywrightPdfBillingPortal;

/**
 * OVHcloud: Playwright login on ovh.com auth, then billing history (PDF links).
 */
class OvhCloudCollector extends BaseCollector
{
    use CollectsPlaywrightPdfBillingPortal;

    public function key(): string
    {
        return 'ovh_cloud';
    }

    public function name(): string
    {
        return 'OVHcloud';
    }

    public function country(): Country
    {
        return Country::FR;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Cloud;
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
        return 'ovh_cloud';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.ovh.com/auth/';
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return 'https://www.ovh.com/manager/#/billing/history';
    }

    protected function billingPortalSeller(): string
    {
        return 'OVH SAS';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'ovh_cloud_browser';
    }
}
