<?php

namespace App\Services\Collectors\Cloud;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;

class Microsoft365BillingCollector extends BaseCollector
{
    public function key(): string
    {
        return 'microsoft_365_billing';
    }

    public function name(): string
    {
        return 'Microsoft 365 / Azure (billing)';
    }

    public function country(): Country
    {
        return Country::US;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Saas;
    }

    public function requiredCredentialKeys(): array
    {
        return ['email', 'password'];
    }
}
