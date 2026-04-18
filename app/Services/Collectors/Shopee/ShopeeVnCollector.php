<?php

namespace App\Services\Collectors\Shopee;

use App\Enums\Country;

class ShopeeVnCollector extends AbstractShopeeMarketplaceCollector
{
    public function key(): string
    {
        return 'shopee_vn';
    }

    public function name(): string
    {
        return 'Shopee Vietnam';
    }

    public function country(): Country
    {
        return Country::VN;
    }

    protected function shopeeHostname(): string
    {
        return 'shopee.vn';
    }
}
