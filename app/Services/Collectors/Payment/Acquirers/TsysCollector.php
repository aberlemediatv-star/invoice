<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class TsysCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'tsys';
    }

    public function name(): string
    {
        return 'TSYS';
    }

    public function country(): Country
    {
        return Country::US;
    }
}
