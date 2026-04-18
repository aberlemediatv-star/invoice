<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class MondayComCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'monday_com';
    }

    public function name(): string
    {
        return 'monday.com';
    }

    public function country(): Country
    {
        return Country::INTL;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Saas;
    }
}
