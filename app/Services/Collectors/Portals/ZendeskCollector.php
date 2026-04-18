<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class ZendeskCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'zendesk';
    }

    public function name(): string
    {
        return 'Zendesk';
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
