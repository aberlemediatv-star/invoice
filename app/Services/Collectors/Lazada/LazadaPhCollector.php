<?php

namespace App\Services\Collectors\Lazada;

use App\Enums\Country;

class LazadaPhCollector extends AbstractLazadaMarketplaceCollector
{
    public function key(): string
    {
        return 'lazada_ph';
    }

    public function name(): string
    {
        return 'Lazada Philippines';
    }

    public function country(): Country
    {
        return Country::PH;
    }

    protected function lazadaHostname(): string
    {
        return 'www.lazada.com.ph';
    }
}
