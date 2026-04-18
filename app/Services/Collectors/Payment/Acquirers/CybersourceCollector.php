<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class CybersourceCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'cybersource';
    }

    public function name(): string
    {
        return 'CyberSource';
    }

    public function country(): Country
    {
        return Country::US;
    }
}
