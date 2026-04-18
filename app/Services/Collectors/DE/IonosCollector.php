<?php

namespace App\Services\Collectors\DE;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Concerns\CollectsPlaywrightPdfBillingPortal;

/**
 * IONOS (United Internet): German customer login and invoice overview.
 */
class IonosCollector extends BaseCollector
{
    use CollectsPlaywrightPdfBillingPortal;

    public function key(): string
    {
        return 'ionos';
    }

    public function name(): string
    {
        return 'IONOS';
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
        return 'ionos';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://login.ionos.de/';
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return 'https://mein.ionos.de/invoices';
    }

    protected function billingPortalSeller(): string
    {
        return 'IONOS SE';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return 'ionos_browser';
    }
}
