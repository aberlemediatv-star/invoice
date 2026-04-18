<?php

namespace App\Services\Collectors\DE;

use App\Services\Collectors\Telecom\AbstractDeTelecomCollector;

class VodafoneDeCollector extends AbstractDeTelecomCollector
{
    public function key(): string
    {
        return 'vodafone_de';
    }

    public function name(): string
    {
        return 'Vodafone (Germany)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.vodafone.de/meinvodafone/account/login';
    }

    protected function billingPortalSeller(): string
    {
        return 'Vodafone';
    }
}
