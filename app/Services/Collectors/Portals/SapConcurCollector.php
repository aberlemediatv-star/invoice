<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class SapConcurCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'sap_concur';
    }

    public function name(): string
    {
        return 'SAP Concur';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Saas;
    }
}
