<?php

namespace App\Services\Collectors\US;

use App\Services\Collectors\Telecom\AbstractUsTelecomCollector;

class VerizonUsCollector extends AbstractUsTelecomCollector
{
    public function key(): string
    {
        return 'verizon_us';
    }

    public function name(): string
    {
        return 'Verizon (USA)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://secure.verizon.com/signin';
    }

    protected function billingPortalSeller(): string
    {
        return 'Verizon';
    }
}
