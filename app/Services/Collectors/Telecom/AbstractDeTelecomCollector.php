<?php

namespace App\Services\Collectors\Telecom;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Telecom\Concerns\CollectsTelecomCustomerPortal;

abstract class AbstractDeTelecomCollector extends BaseCollector
{
    use CollectsTelecomCustomerPortal;

    public function country(): Country
    {
        return Country::DE;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Telecom;
    }

    public function requiredCredentialKeys(): array
    {
        return ['email', 'password'];
    }

    protected function telecomPortalLogContext(): string
    {
        return 'DE telecom';
    }

    protected function billingPortalCurrency(): string
    {
        return 'EUR';
    }

    protected function billingMetadataSource(): string
    {
        return $this->key().'_browser';
    }
}
