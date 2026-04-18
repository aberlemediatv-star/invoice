<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class ServicenowCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'servicenow';
    }

    public function name(): string
    {
        return 'ServiceNow';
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
