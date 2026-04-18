<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Models\Portal;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Concerns\CollectsPlaywrightPdfBillingPortal;

/**
 * Cloudflare Dashboard. Optional credential key `account_id` targets the invoices URL for that account.
 */
class CloudflareCollector extends BaseCollector
{
    use CollectsPlaywrightPdfBillingPortal;

    public function key(): string
    {
        return 'cloudflare';
    }

    public function name(): string
    {
        return 'Cloudflare';
    }

    public function country(): Country
    {
        return Country::US;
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
        return 'cloudflare';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://dash.cloudflare.com/login';
    }

    protected function billingPortalPostLoginUrlFromPortal(Portal $portal): ?string
    {
        $aid = trim((string) ($this->credentials($portal)['account_id'] ?? ''));
        if ($aid !== '') {
            return 'https://dash.cloudflare.com/'.$aid.'/billing/invoices';
        }

        return 'https://dash.cloudflare.com';
    }

    protected function billingPortalSeller(): string
    {
        return 'Cloudflare, Inc.';
    }

    protected function billingPortalCurrency(): string
    {
        return 'USD';
    }

    protected function billingMetadataSource(): string
    {
        return 'cloudflare_browser';
    }
}
