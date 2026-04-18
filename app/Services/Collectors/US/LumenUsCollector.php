<?php

namespace App\Services\Collectors\US;

use App\Services\Collectors\Telecom\AbstractUsTelecomCollector;

class LumenUsCollector extends AbstractUsTelecomCollector
{
    public function key(): string
    {
        return 'lumen_us';
    }

    public function name(): string
    {
        return 'Lumen / CenturyLink (USA)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.centurylink.com/home/help/sign-in.html';
    }

    protected function billingPortalSeller(): string
    {
        return 'Lumen';
    }
}
