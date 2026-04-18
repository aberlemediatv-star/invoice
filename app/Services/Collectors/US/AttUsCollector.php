<?php

namespace App\Services\Collectors\US;

use App\Services\Collectors\Telecom\AbstractUsTelecomCollector;

class AttUsCollector extends AbstractUsTelecomCollector
{
    public function key(): string
    {
        return 'att_us';
    }

    public function name(): string
    {
        return 'AT&T (USA)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.att.com/acctmgmt/login';
    }

    protected function billingPortalSeller(): string
    {
        return 'AT&T';
    }
}
