<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Enums\Country;

class AuthorizeNetCollector extends AbstractCardAcquirerCollector
{
    public function key(): string
    {
        return 'authorize_net';
    }

    public function name(): string
    {
        return 'Authorize.Net';
    }

    public function country(): Country
    {
        return Country::US;
    }
}
