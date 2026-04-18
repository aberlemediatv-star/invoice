<?php

namespace App\Services\Collectors\Mobility;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractMobilityPlaywrightPortalCollector;

/**
 * Grab for Business (Thailand): corporate expense / billing area after login.
 *
 * @see https://developer.grab.com/docs/ Partner APIs exist but are not a drop-in “passenger receipt export”.
 */
class GrabThailandCollector extends AbstractMobilityPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'grab_th';
    }

    public function name(): string
    {
        return 'Grab for Business (Thailand)';
    }

    public function country(): Country
    {
        return Country::TH;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://business.grab.com/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://forbusiness.grab.com/th/teams/finance';
    }

    protected function saasSeller(): string
    {
        return 'Grab (Thailand) Co., Ltd.';
    }

    protected function saasCurrency(): string
    {
        return 'THB';
    }

    protected function saasMetadataSource(): string
    {
        return 'grab_th_browser';
    }
}
