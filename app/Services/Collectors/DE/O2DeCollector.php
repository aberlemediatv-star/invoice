<?php

namespace App\Services\Collectors\DE;

use App\Services\Collectors\Telecom\AbstractDeTelecomCollector;

class O2DeCollector extends AbstractDeTelecomCollector
{
    public function key(): string
    {
        return 'o2_de';
    }

    public function name(): string
    {
        return 'O2 (Telefónica Germany)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.o2online.de/e-services/';
    }

    protected function billingPortalSeller(): string
    {
        return 'O2';
    }
}
