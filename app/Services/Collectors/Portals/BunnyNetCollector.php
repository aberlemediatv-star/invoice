<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Concerns\CollectsPlaywrightPdfBillingPortal;

/**
 * bunny.net customer panel (CDN / storage billing, PDF receipts).
 */
class BunnyNetCollector extends BaseCollector
{
    use CollectsPlaywrightPdfBillingPortal;

    public function key(): string
    {
        return 'bunny_net';
    }

    public function name(): string
    {
        return 'bunny.net';
    }

    public function country(): Country
    {
        return Country::NL;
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
        return 'bunny_net';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://panel.bunny.net/';
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return 'https://panel.bunny.net/billing';
    }

    protected function billingPortalSeller(): string
    {
        return 'BunnyWay d.o.o.';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'bunny_net_browser';
    }
}
