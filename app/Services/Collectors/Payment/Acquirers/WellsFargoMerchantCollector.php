<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class WellsFargoMerchantCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'wells_fargo_merchant';
    }

    public function name(): string
    {
        return 'Wells Fargo Merchant Services';
    }

    public function country(): Country
    {
        return Country::US;
    }
}
