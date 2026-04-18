<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class TencentCloudCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'tencent_cloud';
    }

    public function name(): string
    {
        return 'Tencent Cloud';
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
