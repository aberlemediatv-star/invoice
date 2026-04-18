<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class ChasePaymentechCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'chase_paymentech';
    }

    public function name(): string
    {
        return 'Chase Paymentech';
    }

    public function country(): Country
    {
        return Country::US;
    }
}
