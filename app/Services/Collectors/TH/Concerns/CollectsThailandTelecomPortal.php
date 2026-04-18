<?php

namespace App\Services\Collectors\TH\Concerns;

use App\Services\Collectors\Telecom\Concerns\CollectsTelecomCustomerPortal;
use App\Services\Collectors\TH\AbstractThailandTelecomCollector;

/**
 * @see AbstractThailandTelecomCollector
 */
trait CollectsThailandTelecomPortal
{
    use CollectsTelecomCustomerPortal;

    protected function telecomPortalLogContext(): string
    {
        return 'Thailand telecom';
    }
}
