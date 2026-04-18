<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class GlobalPaymentsCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'global_payments';
    }

    public function name(): string
    {
        return 'Global Payments';
    }

    public function country(): Country
    {
        return Country::US;
    }
}
