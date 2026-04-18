<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class DocusignCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'docusign';
    }

    public function name(): string
    {
        return 'DocuSign';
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
