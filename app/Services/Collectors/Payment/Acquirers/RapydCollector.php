<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class RapydCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'rapyd';
    }

    public function name(): string
    {
        return 'Rapyd';
    }

    public function country(): Country
    {
        return Country::US;
    }
}
