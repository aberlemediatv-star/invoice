<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class CanvaCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'canva';
    }

    public function name(): string
    {
        return 'Canva';
    }

    public function country(): Country
    {
        return Country::AU;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Saas;
    }
}
