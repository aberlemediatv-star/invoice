<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class IbmCloudCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'ibm_cloud';
    }

    public function name(): string
    {
        return 'IBM Cloud';
    }

    public function country(): Country
    {
        return Country::US;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Cloud;
    }
}
