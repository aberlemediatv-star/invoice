<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class EcommpayCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'ecommpay';
    }

    public function name(): string
    {
        return 'Ecommpay';
    }

    public function country(): Country
    {
        return Country::DE;
    }
}
