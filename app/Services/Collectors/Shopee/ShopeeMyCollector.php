<?php

namespace App\Services\Collectors\Shopee;

use App\Enums\Country;

class ShopeeMyCollector extends AbstractShopeeMarketplaceCollector
{
    public function key(): string
    {
        return 'shopee_my';
    }

    public function name(): string
    {
        return 'Shopee Malaysia';
    }

    public function country(): Country
    {
        return Country::MY;
    }

    protected function shopeeHostname(): string
    {
        return 'shopee.com.my';
    }
}
