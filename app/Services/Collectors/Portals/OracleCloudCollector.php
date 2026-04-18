<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class OracleCloudCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'oracle_cloud';
    }

    public function name(): string
    {
        return 'Oracle Cloud Infrastructure (OCI)';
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
