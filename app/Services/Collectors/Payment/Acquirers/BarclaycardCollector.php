<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class BarclaycardCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'barclaycard';
    }

    public function name(): string
    {
        return 'Barclaycard Payments';
    }

    public function country(): Country
    {
        return Country::UK;
    }
}
