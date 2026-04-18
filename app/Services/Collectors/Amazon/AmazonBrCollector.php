<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonBrCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_br';
    }

    public function name(): string
    {
        return 'Amazon.com.br';
    }

    public function country(): Country
    {
        return Country::BR;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.com.br';
    }
}
