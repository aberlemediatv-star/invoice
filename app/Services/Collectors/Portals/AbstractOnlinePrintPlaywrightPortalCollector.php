<?php

namespace App\Services\Collectors\Portals;

use App\Enums\PortalCategory;

/**
 * Online print shop: Playwright login → orders / invoices → PDF links.
 */
abstract class AbstractOnlinePrintPlaywrightPortalCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function category(): PortalCategory
    {
        return PortalCategory::Print;
    }
}
