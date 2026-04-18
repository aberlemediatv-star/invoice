<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class PayoneCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'payone';
    }

    public function name(): string
    {
        return 'Payone';
    }

    public function country(): Country
    {
        return Country::DE;
    }
}
