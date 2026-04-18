<?php

namespace App\Services\Collectors\US;

use App\Services\Collectors\Telecom\AbstractUsTelecomCollector;

class FrontierUsCollector extends AbstractUsTelecomCollector
{
    public function key(): string
    {
        return 'frontier_us';
    }

    public function name(): string
    {
        return 'Frontier Communications';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://frontier.com/login';
    }

    protected function billingPortalSeller(): string
    {
        return 'Frontier';
    }
}
