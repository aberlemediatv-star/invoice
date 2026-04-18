<?php

namespace App\Services\Collectors\Shopee;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Shopee\Concerns\CollectsShopeeMarketplacePortal;

/**
 * Regional Shopee storefront: buyer login + purchase history PDF discovery.
 */
abstract class AbstractShopeeMarketplaceCollector extends BaseCollector
{
    use CollectsShopeeMarketplacePortal;

    public function category(): PortalCategory
    {
        return PortalCategory::Ecommerce;
    }

    public function requiredCredentialKeys(): array
    {
        return ['email', 'password'];
    }

    /**
     * e.g. shopee.co.th, shopee.sg (no scheme).
     */
    abstract protected function shopeeHostname(): string;

    protected function billingPortalLoginUrl(): string
    {
        return 'https://'.$this->shopeeHostname().'/buyer/login';
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return 'https://'.$this->shopeeHostname().'/user/purchase/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Shopee';
    }

    protected function billingPortalCurrency(): string
    {
        return match ($this->country()) {
            Country::SG => 'SGD',
            Country::MY => 'MYR',
            Country::TH => 'THB',
            Country::VN => 'VND',
            Country::PH => 'PHP',
            Country::ID => 'IDR',
            Country::TW => 'TWD',
            Country::BR => 'BRL',
            Country::MX => 'MXN',
            Country::PL => 'PLN',
            default => 'USD',
        };
    }

    protected function billingMetadataSource(): string
    {
        return $this->key().'_browser';
    }
}
