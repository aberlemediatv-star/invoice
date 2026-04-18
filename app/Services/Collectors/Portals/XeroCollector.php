<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class XeroCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'xero';
    }

    public function name(): string
    {
        return 'Xero';
    }

    public function country(): Country
    {
        return Country::NZ;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Saas;
    }
}
