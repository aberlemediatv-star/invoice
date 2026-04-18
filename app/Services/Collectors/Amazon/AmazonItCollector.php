<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonItCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_it';
    }

    public function name(): string
    {
        return 'Amazon.it';
    }

    public function country(): Country
    {
        return Country::IT;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.it';
    }
}
