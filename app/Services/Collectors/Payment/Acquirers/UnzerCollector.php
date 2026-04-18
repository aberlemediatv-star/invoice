<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class UnzerCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'unzer';
    }

    public function name(): string
    {
        return 'Unzer';
    }

    public function country(): Country
    {
        return Country::DE;
    }
}
