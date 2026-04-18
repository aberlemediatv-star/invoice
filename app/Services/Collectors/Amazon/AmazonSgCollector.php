<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonSgCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_sg';
    }

    public function name(): string
    {
        return 'Amazon.sg';
    }

    public function country(): Country
    {
        return Country::SG;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.sg';
    }
}
