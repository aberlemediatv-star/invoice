<?php

namespace App\Services\Collectors\DE;

use App\Services\Collectors\Telecom\AbstractDeTelecomCollector;

class EinsUndEinsDeCollector extends AbstractDeTelecomCollector
{
    public function key(): string
    {
        return 'einsundeins_de';
    }

    public function name(): string
    {
        return '1&1 (Germany)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://login.1und1.de/';
    }

    protected function billingPortalPostLoginUrl(): ?string
    {
        return 'https://control-center.1und1.de/';
    }

    protected function billingPortalSeller(): string
    {
        return '1&1';
    }
}
