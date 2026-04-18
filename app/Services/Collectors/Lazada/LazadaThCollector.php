<?php

namespace App\Services\Collectors\Lazada;

use App\Enums\Country;

class LazadaThCollector extends AbstractLazadaMarketplaceCollector
{
    public function key(): string
    {
        return 'lazada_th';
    }

    public function name(): string
    {
        return 'Lazada Thailand';
    }

    public function country(): Country
    {
        return Country::TH;
    }

    protected function lazadaHostname(): string
    {
        return 'www.lazada.co.th';
    }
}
