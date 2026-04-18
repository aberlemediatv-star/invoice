<?php

namespace App\Services\Collectors\Lazada;

use App\Enums\Country;

class LazadaIdCollector extends AbstractLazadaMarketplaceCollector
{
    public function key(): string
    {
        return 'lazada_id';
    }

    public function name(): string
    {
        return 'Lazada Indonesia';
    }

    public function country(): Country
    {
        return Country::ID;
    }

    protected function lazadaHostname(): string
    {
        return 'www.lazada.co.id';
    }
}
