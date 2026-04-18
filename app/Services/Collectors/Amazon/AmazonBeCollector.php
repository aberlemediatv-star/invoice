<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonBeCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_be';
    }

    public function name(): string
    {
        return 'Amazon.com.be';
    }

    public function country(): Country
    {
        return Country::BE;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.com.be';
    }
}
