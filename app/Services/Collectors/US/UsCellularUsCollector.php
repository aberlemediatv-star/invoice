<?php

namespace App\Services\Collectors\US;

use App\Services\Collectors\Telecom\AbstractUsTelecomCollector;

class UsCellularUsCollector extends AbstractUsTelecomCollector
{
    public function key(): string
    {
        return 'uscellular_us';
    }

    public function name(): string
    {
        return 'U.S. Cellular';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.uscellular.com/my-account';
    }

    protected function billingPortalSeller(): string
    {
        return 'U.S. Cellular';
    }
}
