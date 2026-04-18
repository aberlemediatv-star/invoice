<?php

namespace App\Services\Collectors\Shopee;

use App\Enums\Country;

class ShopeeSgCollector extends AbstractShopeeMarketplaceCollector
{
    public function key(): string
    {
        return 'shopee_sg';
    }

    public function name(): string
    {
        return 'Shopee Singapore';
    }

    public function country(): Country
    {
        return Country::SG;
    }

    protected function shopeeHostname(): string
    {
        return 'shopee.sg';
    }
}
