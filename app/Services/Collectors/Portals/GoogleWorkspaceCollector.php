<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class GoogleWorkspaceCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'google_workspace';
    }

    public function name(): string
    {
        return 'Google Workspace';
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
