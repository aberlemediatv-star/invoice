<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class TypeformCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'typeform';
    }

    public function name(): string
    {
        return 'Typeform';
    }

    public function country(): Country
    {
        return Country::ES;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Saas;
    }
}
