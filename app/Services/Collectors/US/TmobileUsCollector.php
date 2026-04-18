<?php

namespace App\Services\Collectors\US;

use App\Services\Collectors\Telecom\AbstractUsTelecomCollector;

class TmobileUsCollector extends AbstractUsTelecomCollector
{
    public function key(): string
    {
        return 'tmobile_us';
    }

    public function name(): string
    {
        return 'T-Mobile USA';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.t-mobile.com/sign-in';
    }

    protected function billingPortalSeller(): string
    {
        return 'T-Mobile';
    }
}
