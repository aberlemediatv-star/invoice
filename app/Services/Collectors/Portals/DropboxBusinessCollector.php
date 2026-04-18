<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class DropboxBusinessCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'dropbox_business';
    }

    public function name(): string
    {
        return 'Dropbox Business';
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
