<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class WixCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'wix';
    }

    public function name(): string
    {
        return 'Wix';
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
