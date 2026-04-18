<?php

namespace App\Services\Collectors\Shopee;

use App\Enums\Country;

class ShopeeTwCollector extends AbstractShopeeMarketplaceCollector
{
    public function key(): string
    {
        return 'shopee_tw';
    }

    public function name(): string
    {
        return 'Shopee Taiwan';
    }

    public function country(): Country
    {
        return Country::TW;
    }

    protected function shopeeHostname(): string
    {
        return 'shopee.tw';
    }
}
