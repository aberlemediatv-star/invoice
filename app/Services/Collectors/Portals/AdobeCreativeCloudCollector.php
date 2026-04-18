<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class AdobeCreativeCloudCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'adobe_creative_cloud';
    }

    public function name(): string
    {
        return 'Adobe Creative Cloud';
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
