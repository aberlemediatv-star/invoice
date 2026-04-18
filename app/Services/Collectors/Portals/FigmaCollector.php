<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class FigmaCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'figma';
    }

    public function name(): string
    {
        return 'Figma';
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
