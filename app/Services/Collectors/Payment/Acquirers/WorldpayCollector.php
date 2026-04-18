<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class WorldpayCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'worldpay';
    }

    public function name(): string
    {
        return 'Worldpay';
    }

    public function country(): Country
    {
        return Country::UK;
    }
}
