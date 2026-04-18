<?php

namespace App\Services\Collectors\Shopee;

use App\Enums\Country;

class ShopeeMxCollector extends AbstractShopeeMarketplaceCollector
{
    public function key(): string
    {
        return 'shopee_mx';
    }

    public function name(): string
    {
        return 'Shopee Mexico';
    }

    public function country(): Country
    {
        return Country::MX;
    }

    protected function shopeeHostname(): string
    {
        return 'shopee.com.mx';
    }
}
