<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonFrCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_fr';
    }

    public function name(): string
    {
        return 'Amazon.fr';
    }

    public function country(): Country
    {
        return Country::FR;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.fr';
    }
}
