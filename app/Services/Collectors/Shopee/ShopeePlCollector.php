<?php

namespace App\Services\Collectors\Shopee;

use App\Enums\Country;

class ShopeePlCollector extends AbstractShopeeMarketplaceCollector
{
    public function key(): string
    {
        return 'shopee_pl';
    }

    public function name(): string
    {
        return 'Shopee Poland';
    }

    public function country(): Country
    {
        return Country::PL;
    }

    protected function shopeeHostname(): string
    {
        return 'shopee.pl';
    }
}
