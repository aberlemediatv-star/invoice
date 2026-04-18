<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class DropboxSignCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'dropbox_sign';
    }

    public function name(): string
    {
        return 'Dropbox Sign (HelloSign)';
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
