<?php

namespace App\Services\Collectors\Shopee;

use App\Enums\Country;

class ShopeeBrCollector extends AbstractShopeeMarketplaceCollector
{
    public function key(): string
    {
        return 'shopee_br';
    }

    public function name(): string
    {
        return 'Shopee Brazil';
    }

    public function country(): Country
    {
        return Country::BR;
    }

    protected function shopeeHostname(): string
    {
        return 'shopee.com.br';
    }
}
