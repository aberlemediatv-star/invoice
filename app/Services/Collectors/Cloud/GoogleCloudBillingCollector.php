<?php

namespace App\Services\Collectors\Cloud;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;

class GoogleCloudBillingCollector extends BaseCollector
{
    public function key(): string
    {
        return 'google_cloud_billing';
    }

    public function name(): string
    {
        return 'Google Cloud (billing & console)';
    }

    public function country(): Country
    {
        return Country::US;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Cloud;
    }

    public function requiredCredentialKeys(): array
    {
        return ['email', 'password'];
    }
}
