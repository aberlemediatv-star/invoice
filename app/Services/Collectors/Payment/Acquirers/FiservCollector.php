<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class FiservCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'fiserv';
    }

    public function name(): string
    {
        return 'Fiserv (First Data)';
    }

    public function country(): Country
    {
        return Country::US;
    }
}
