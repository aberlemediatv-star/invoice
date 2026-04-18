<?php

namespace App\Services\Collectors\US;

use App\Services\Collectors\Telecom\AbstractUsTelecomCollector;

class CoxUsCollector extends AbstractUsTelecomCollector
{
    public function key(): string
    {
        return 'cox_us';
    }

    public function name(): string
    {
        return 'Cox Communications';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.cox.com/residential/sign-in.html';
    }

    protected function billingPortalSeller(): string
    {
        return 'Cox';
    }
}
