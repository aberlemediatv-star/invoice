<?php

namespace App\Services\Collectors\DE;

use App\Services\Collectors\Telecom\AbstractDeTelecomCollector;

class FreenetDeCollector extends AbstractDeTelecomCollector
{
    public function key(): string
    {
        return 'freenet_de';
    }

    public function name(): string
    {
        return 'freenet FMD (Germany)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.freenet-mobilfunk.de/kundenlogin/';
    }

    protected function billingPortalSeller(): string
    {
        return 'freenet';
    }
}
