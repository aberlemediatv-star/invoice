<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonNlCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_nl';
    }

    public function name(): string
    {
        return 'Amazon.nl';
    }

    public function country(): Country
    {
        return Country::NL;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.nl';
    }
}
