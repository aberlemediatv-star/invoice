<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class TrustPaymentsCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'trust_payments';
    }

    public function name(): string
    {
        return 'Trust Payments';
    }

    public function country(): Country
    {
        return Country::UK;
    }
}
