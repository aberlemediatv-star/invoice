<?php

/**
 * Ride-hailing & mobility corporate portals (Grab for Business, etc.).
 * Playwright: same pattern as SaaS PDF billing — not Grab’s partner developer APIs.
 */
return [
    'grab_th' => \App\Services\Collectors\Mobility\GrabThailandCollector::class,
    'grab_sg' => \App\Services\Collectors\Mobility\GrabSingaporeCollector::class,
];
