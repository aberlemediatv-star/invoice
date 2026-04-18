<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class ElavonCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'elavon';
    }

    public function name(): string
    {
        return 'Elavon';
    }

    public function country(): Country
    {
        return Country::US;
    }
}
