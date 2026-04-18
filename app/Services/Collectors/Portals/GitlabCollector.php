<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class GitlabCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'gitlab';
    }

    public function name(): string
    {
        return 'GitLab';
    }

    public function country(): Country
    {
        return Country::INTL;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Saas;
    }
}
