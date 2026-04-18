<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class IntercomCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'intercom';
    }

    public function name(): string
    {
        return 'Intercom';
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
