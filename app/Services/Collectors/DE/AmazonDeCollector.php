<?php

namespace App\Services\Collectors\DE;

use App\Enums\Country;
use App\Services\Collectors\Amazon\AbstractAmazonMarketplaceCollector;

class AmazonDeCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_de';
    }

    public function name(): string
    {
        return 'Amazon.de';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.de';
    }
}
