<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

/**
 * American Express merchant acquiring (global; regional portals differ) — registry only; no automated PDF API here.
 */
class AmericanExpressMerchantCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'amex_merchant';
    }

    public function name(): string
    {
        return 'American Express (merchant, all countries)';
    }

    public function country(): Country
    {
        return Country::INTL;
    }
}
