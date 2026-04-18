<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class AirtableCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'airtable';
    }

    public function name(): string
    {
        return 'Airtable';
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
