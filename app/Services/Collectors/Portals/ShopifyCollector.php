<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class ShopifyCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'shopify';
    }

    public function name(): string
    {
        return 'Shopify';
    }

    public function country(): Country
    {
        return Country::CA;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Saas;
    }
}
