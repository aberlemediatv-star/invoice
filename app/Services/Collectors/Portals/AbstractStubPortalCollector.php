<?php

namespace App\Services\Collectors\Portals;

use App\Services\Collectors\BaseCollector;

/**
 * Placeholder portal for vendor billing / self-service login (email + password).
 * Collection is implemented per vendor when Playwright or API integration is added.
 */
abstract class AbstractStubPortalCollector extends BaseCollector
{
    /**
     * @return list<string>
     */
    public function requiredCredentialKeys(): array
    {
        return ['email', 'password'];
    }
}
