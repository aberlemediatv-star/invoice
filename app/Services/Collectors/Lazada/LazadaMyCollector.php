<?php

namespace App\Services\Collectors\Lazada;

use App\Enums\Country;

class LazadaMyCollector extends AbstractLazadaMarketplaceCollector
{
    public function key(): string
    {
        return 'lazada_my';
    }

    public function name(): string
    {
        return 'Lazada Malaysia';
    }

    public function country(): Country
    {
        return Country::MY;
    }

    protected function lazadaHostname(): string
    {
        return 'www.lazada.com.my';
    }
}
