<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class AlibabaCloudCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'alibaba_cloud';
    }

    public function name(): string
    {
        return 'Alibaba Cloud';
    }

    public function country(): Country
    {
        return Country::CN;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Cloud;
    }
}
