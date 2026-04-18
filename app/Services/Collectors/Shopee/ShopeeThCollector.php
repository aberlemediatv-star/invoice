<?php

namespace App\Services\Collectors\Shopee;

use App\Enums\Country;

class ShopeeThCollector extends AbstractShopeeMarketplaceCollector
{
    public function key(): string
    {
        return 'shopee_th';
    }

    public function name(): string
    {
        return 'Shopee Thailand';
    }

    public function country(): Country
    {
        return Country::TH;
    }

    protected function shopeeHostname(): string
    {
        return 'shopee.co.th';
    }
}
