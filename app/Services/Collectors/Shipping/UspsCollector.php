<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

/**
 * USPS Business Portal: Browser-based login → download invoice PDFs.
 * Credentials: email + password for USPS.com business account.
 */
class UspsCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'usps';
    }

    protected function carrierLabel(): string
    {
        return 'USPS';
    }

    protected function carrierCountry(): Country
    {
        return Country::US;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://reg.usps.com/entreg/LoginAction_input';
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return 'https://gateway.usps.com/eAdmin/view/knowledge';
    }

    protected function billingPortalSeller(): string
    {
        return 'United States Postal Service';
    }

    protected function billingPortalCurrency(): string
    {
        return 'USD';
    }

    protected function billingMetadataSource(): string
    {
        return 'usps_browser';
    }
}
