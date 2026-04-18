<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;

/**
 * Parcel / post carriers: use {@see Concerns\CollectsPlaywrightBillingPortal} for a standard
 * email+password Playwright flow, or override {@see BaseCollector::collect()} for APIs (Stripe-style).
 */
abstract class AbstractCarrierCollector extends BaseCollector
{
    abstract protected function carrierKey(): string;

    abstract protected function carrierLabel(): string;

    abstract protected function carrierCountry(): Country;

    public function key(): string
    {
        return $this->carrierKey();
    }

    public function name(): string
    {
        return $this->carrierLabel();
    }

    public function country(): Country
    {
        return $this->carrierCountry();
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Shipping;
    }

    /**
     * @return list<string>
     */
    public function requiredCredentialKeys(): array
    {
        return ['email', 'password'];
    }
}
