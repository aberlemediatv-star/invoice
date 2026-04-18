<?php

namespace App\Services\Collectors\TH;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\TH\Concerns\CollectsThailandTelecomPortal;

/**
 * Thai mobile / fixed-line operator self-care portal (Playwright).
 */
abstract class AbstractThailandTelecomCollector extends BaseCollector
{
    use CollectsThailandTelecomPortal;

    public function country(): Country
    {
        return Country::TH;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Telecom;
    }

    public function requiredCredentialKeys(): array
    {
        return ['email', 'password'];
    }

    protected function billingPortalCurrency(): string
    {
        return 'THB';
    }

    protected function billingMetadataSource(): string
    {
        return $this->key().'_browser';
    }
}
