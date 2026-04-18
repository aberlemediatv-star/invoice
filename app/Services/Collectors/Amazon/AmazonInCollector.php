<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonInCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_in';
    }

    public function name(): string
    {
        return 'Amazon.in';
    }

    public function country(): Country
    {
        return Country::IN;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.in';
    }
}
