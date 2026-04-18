<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class OracleNetsuiteCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'oracle_netsuite';
    }

    public function name(): string
    {
        return 'Oracle NetSuite';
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
