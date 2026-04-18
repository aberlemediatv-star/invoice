<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class FreshbooksCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'freshbooks';
    }

    public function name(): string
    {
        return 'FreshBooks';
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
