<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class BambooHrCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'bamboohr';
    }

    public function name(): string
    {
        return 'BambooHR';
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
