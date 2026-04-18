<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class DiscoverMerchantCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'discover_merchant';
    }

    public function name(): string
    {
        return 'Discover Global Network (merchant)';
    }

    public function country(): Country
    {
        return Country::US;
    }
}
