<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonSaCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_sa';
    }

    public function name(): string
    {
        return 'Amazon.sa';
    }

    public function country(): Country
    {
        return Country::SA;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.sa';
    }
}
