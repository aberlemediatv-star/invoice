<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class SalesforceCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'salesforce';
    }

    public function name(): string
    {
        return 'Salesforce';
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
