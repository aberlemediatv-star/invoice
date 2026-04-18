<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class CheckoutComCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'checkout_com';
    }

    public function name(): string
    {
        return 'Checkout.com';
    }

    public function country(): Country
    {
        return Country::NL;
    }
}
