<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class WorkdayCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'workday';
    }

    public function name(): string
    {
        return 'Workday';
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
