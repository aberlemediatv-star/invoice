<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class HeartlandCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'heartland';
    }

    public function name(): string
    {
        return 'Heartland Payment Systems';
    }

    public function country(): Country
    {
        return Country::US;
    }
}
