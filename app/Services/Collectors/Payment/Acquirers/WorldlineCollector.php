<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class WorldlineCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'worldline';
    }

    public function name(): string
    {
        return 'Worldline';
    }

    public function country(): Country
    {
        return Country::NL;
    }
}
