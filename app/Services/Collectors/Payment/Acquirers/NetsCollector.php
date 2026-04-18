<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class NetsCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'nets';
    }

    public function name(): string
    {
        return 'Nets / Nexi';
    }

    public function country(): Country
    {
        return Country::DK;
    }
}
