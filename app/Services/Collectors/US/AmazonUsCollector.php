<?php

namespace App\Services\Collectors\US;

use App\Enums\Country;
use App\Services\Collectors\Amazon\AbstractAmazonMarketplaceCollector;

class AmazonUsCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_us';
    }

    public function name(): string
    {
        return 'Amazon.com';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.com';
    }
}
