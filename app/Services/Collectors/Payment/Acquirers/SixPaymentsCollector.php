<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class SixPaymentsCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'six_payments';
    }

    public function name(): string
    {
        return 'SIX Payment Services';
    }

    public function country(): Country
    {
        return Country::CH;
    }
}
