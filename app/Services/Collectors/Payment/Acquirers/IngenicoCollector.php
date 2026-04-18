<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class IngenicoCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'ingenico';
    }

    public function name(): string
    {
        return 'Ingenico (Worldline)';
    }

    public function country(): Country
    {
        return Country::FR;
    }
}
