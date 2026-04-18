<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonSeCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_se';
    }

    public function name(): string
    {
        return 'Amazon.se';
    }

    public function country(): Country
    {
        return Country::SE;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.se';
    }
}
