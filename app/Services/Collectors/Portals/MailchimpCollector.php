<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;
use App\Enums\PortalCategory;

class MailchimpCollector extends AbstractStubPortalCollector
{
    public function key(): string
    {
        return 'mailchimp';
    }

    public function name(): string
    {
        return 'Mailchimp (Intuit)';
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
