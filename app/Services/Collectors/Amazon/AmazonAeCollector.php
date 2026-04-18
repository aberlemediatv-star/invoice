<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonAeCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_ae';
    }

    public function name(): string
    {
        return 'Amazon.ae';
    }

    public function country(): Country
    {
        return Country::AE;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.ae';
    }
}
