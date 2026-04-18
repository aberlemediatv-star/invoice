<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class MaverickPaymentsCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'maverick_payments';
    }

    public function name(): string
    {
        return 'Maverick Payments';
    }

    public function country(): Country
    {
        return Country::US;
    }
}
