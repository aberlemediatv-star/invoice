<?php

namespace App\Services\Collectors\US;

use App\Services\Collectors\Telecom\AbstractUsTelecomCollector;

class XfinityUsCollector extends AbstractUsTelecomCollector
{
    public function key(): string
    {
        return 'xfinity_us';
    }

    public function name(): string
    {
        return 'Xfinity (Comcast)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://login.xfinity.com/login';
    }

    protected function billingPortalSeller(): string
    {
        return 'Comcast Xfinity';
    }
}
