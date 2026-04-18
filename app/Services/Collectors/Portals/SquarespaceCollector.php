<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class SquarespaceCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'squarespace';
    }

    public function name(): string
    {
        return 'Squarespace';
    }

    public function country(): Country
    {
        return Country::US;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Saas;
    }
}
