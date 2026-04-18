<?php

namespace App\Services\Collectors\Shopee;

use App\Enums\Country;

class ShopeeIdCollector extends AbstractShopeeMarketplaceCollector
{
    public function key(): string
    {
        return 'shopee_id';
    }

    public function name(): string
    {
        return 'Shopee Indonesia';
    }

    public function country(): Country
    {
        return Country::ID;
    }

    protected function shopeeHostname(): string
    {
        return 'shopee.co.id';
    }
}
