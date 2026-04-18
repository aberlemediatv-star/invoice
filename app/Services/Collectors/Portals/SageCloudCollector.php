<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class SageCloudCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'sage_cloud';
    }

    public function name(): string
    {
        return 'Sage (cloud)';
    }

    public function country(): Country
    {
        return Country::UK;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Saas;
    }
}
