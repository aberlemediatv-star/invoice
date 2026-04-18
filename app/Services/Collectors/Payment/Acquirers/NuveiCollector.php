<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class NuveiCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'nuvei';
    }

    public function name(): string
    {
        return 'Nuvei';
    }

    public function country(): Country
    {
        return Country::CA;
    }
}
