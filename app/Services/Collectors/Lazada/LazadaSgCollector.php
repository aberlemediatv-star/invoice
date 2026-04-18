<?php

namespace App\Services\Collectors\Lazada;

use App\Enums\Country;

class LazadaSgCollector extends AbstractLazadaMarketplaceCollector
{
    public function key(): string
    {
        return 'lazada_sg';
    }

    public function name(): string
    {
        return 'Lazada Singapore';
    }

    public function country(): Country
    {
        return Country::SG;
    }

    protected function lazadaHostname(): string
    {
        return 'www.lazada.sg';
    }
}
