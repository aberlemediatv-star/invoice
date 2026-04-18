<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class MiroCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'miro';
    }

    public function name(): string
    {
        return 'Miro';
    }

    public function country(): Country
    {
        return Country::NL;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Saas;
    }
}
