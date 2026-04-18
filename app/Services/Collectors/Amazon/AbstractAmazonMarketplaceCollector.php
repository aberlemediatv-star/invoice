<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\Amazon\Concerns\CollectsAmazonMarketplacePortal;
use App\Services\Collectors\BaseCollector;

/**
 * Regional Amazon storefront: Playwright login + order history PDF discovery.
 */
abstract class AbstractAmazonMarketplaceCollector extends BaseCollector
{
    use CollectsAmazonMarketplacePortal;

    public function category(): PortalCategory
    {
        return PortalCategory::Ecommerce;
    }

    public function requiredCredentialKeys(): array
    {
        return ['email', 'password'];
    }

    /**
     * e.g. www.amazon.de, www.amazon.com
     */
    abstract protected function amazonHostname(): string;

    protected function billingPortalLoginUrl(): string
    {
        return 'https://'.$this->amazonHostname().'/ap/signin';
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return 'https://'.$this->amazonHostname().'/gp/css/order-history';
    }

    protected function billingPortalSeller(): string
    {
        return 'Amazon';
    }

    protected function billingPortalCurrency(): string
    {
        return match ($this->country()) {
            Country::DE, Country::FR, Country::ES, Country::IT, Country::NL, Country::BE => 'EUR',
            Country::UK => 'GBP',
            Country::US => 'USD',
            Country::JP => 'JPY',
            Country::CA => 'CAD',
            Country::IN => 'INR',
            Country::AU => 'AUD',
            Country::SE => 'SEK',
            Country::PL => 'PLN',
            Country::MX => 'MXN',
            Country::BR => 'BRL',
            Country::SG => 'SGD',
            Country::AE => 'AED',
            Country::SA => 'SAR',
            default => 'USD',
        };
    }

    protected function billingMetadataSource(): string
    {
        return $this->key().'_browser';
    }
}
