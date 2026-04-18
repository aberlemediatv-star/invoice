<?php

namespace App\Services\Collectors\Lazada;

use App\Enums\Country;

class LazadaVnCollector extends AbstractLazadaMarketplaceCollector
{
    public function key(): string
    {
        return 'lazada_vn';
    }

    public function name(): string
    {
        return 'Lazada Vietnam';
    }

    public function country(): Country
    {
        return Country::VN;
    }

    protected function lazadaHostname(): string
    {
        return 'www.lazada.vn';
    }
}
