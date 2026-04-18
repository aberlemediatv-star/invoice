<?php

namespace App\Services\Collectors\Lazada;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Lazada\Concerns\CollectsLazadaMarketplacePortal;

/**
 * Regional Lazada storefront: account login + order list PDF discovery.
 */
abstract class AbstractLazadaMarketplaceCollector extends BaseCollector
{
    use CollectsLazadaMarketplacePortal;

    public function category(): PortalCategory
    {
        return PortalCategory::Ecommerce;
    }

    public function requiredCredentialKeys(): array
    {
        return ['email', 'password'];
    }

    /**
     * e.g. www.lazada.co.th (no scheme).
     */
    abstract protected function lazadaHostname(): string;

    protected function billingPortalLoginUrl(): string
    {
        return 'https://'.$this->lazadaHostname().'/customer/account/login';
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return 'https://'.$this->lazadaHostname().'/order/orderList';
    }

    protected function billingPortalSeller(): string
    {
        return 'Lazada';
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
            default => 'USD',
        };
    }

    protected function billingMetadataSource(): string
    {
        return $this->key().'_browser';
    }
}
