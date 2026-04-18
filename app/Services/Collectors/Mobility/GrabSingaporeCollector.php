<?php

namespace App\Services\Collectors\Mobility;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractMobilityPlaywrightPortalCollector;

/** Grab for Business (Singapore) — same global login, regional teams dashboard. */
class GrabSingaporeCollector extends AbstractMobilityPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'grab_sg';
    }

    public function name(): string
    {
        return 'Grab for Business (Singapore)';
    }

    public function country(): Country
    {
        return Country::SG;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://business.grab.com/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://forbusiness.grab.com/sg/teams/finance';
    }

    protected function saasSeller(): string
    {
        return 'GrabTaxi Holdings Pte. Ltd.';
    }

    protected function saasCurrency(): string
    {
        return 'SGD';
    }

    protected function saasMetadataSource(): string
    {
        return 'grab_sg_browser';
    }
}
