<?php

namespace App\Services\Collectors\DE;

use App\Services\Collectors\Telecom\AbstractDeTelecomCollector;

class CongstarDeCollector extends AbstractDeTelecomCollector
{
    public function key(): string
    {
        return 'congstar_de';
    }

    public function name(): string
    {
        return 'congstar (Germany)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.congstar.de/meinkonto/';
    }

    protected function billingPortalSeller(): string
    {
        return 'congstar';
    }
}
