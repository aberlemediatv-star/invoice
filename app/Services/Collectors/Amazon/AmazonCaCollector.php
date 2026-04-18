<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonCaCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_ca';
    }

    public function name(): string
    {
        return 'Amazon.ca';
    }

    public function country(): Country
    {
        return Country::CA;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.ca';
    }
}
