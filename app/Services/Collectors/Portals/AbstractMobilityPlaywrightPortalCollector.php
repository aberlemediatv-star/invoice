<?php

namespace App\Services\Collectors\Portals;

use App\Enums\PortalCategory;

/**
 * Mobility / ride platforms: Playwright login → corporate or account billing area → PDF links.
 *
 * Note: Grab’s public developer APIs (developer.grab.com) target partners (rides, food, GFB Partner API);
 * they do not replace a logged-in Grab for Business web session for consolidated invoices.
 */
abstract class AbstractMobilityPlaywrightPortalCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function category(): PortalCategory
    {
        return PortalCategory::Mobility;
    }
}
