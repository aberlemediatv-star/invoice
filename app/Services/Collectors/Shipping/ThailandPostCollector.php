<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

/**
 * Thailand Post: Browser-based login → download invoices from business portal.
 * Credentials: email + password.
 */
class ThailandPostCollector extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return 'thailand_post';
    }

    protected function carrierLabel(): string
    {
        return 'Thailand Post';
    }

    protected function carrierCountry(): Country
    {
        return Country::TH;
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.thailandpost.co.th/member-th.html';
    }

    protected function billingPortalSeller(): string
    {
        return 'Thailand Post Co., Ltd.';
    }

    protected function billingPortalCurrency(): string
    {
        return 'THB';
    }

    protected function billingMetadataSource(): string
    {
        return 'thailand_post_browser';
    }
}
