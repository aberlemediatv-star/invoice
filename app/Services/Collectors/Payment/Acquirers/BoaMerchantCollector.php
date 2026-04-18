<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class BoaMerchantCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'boa_merchant';
    }

    public function name(): string
    {
        return 'Bank of America Merchant Services';
    }

    public function country(): Country
    {
        return Country::US;
    }
}
