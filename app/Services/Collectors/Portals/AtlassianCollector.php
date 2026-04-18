<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class AtlassianCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'atlassian';
    }

    public function name(): string
    {
        return 'Atlassian (Jira, Confluence, Bitbucket)';
    }

    public function country(): Country
    {
        return Country::AU;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Saas;
    }
}
