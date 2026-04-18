<?php

namespace App\Services\Collectors\Shopee;

use App\Enums\Country;

class ShopeePhCollector extends AbstractShopeeMarketplaceCollector
{
    public function key(): string
    {
        return 'shopee_ph';
    }

    public function name(): string
    {
        return 'Shopee Philippines';
    }

    public function country(): Country
    {
        return Country::PH;
    }

    protected function shopeeHostname(): string
    {
        return 'shopee.ph';
    }
}
