<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonEsCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_es';
    }

    public function name(): string
    {
        return 'Amazon.es';
    }

    public function country(): Country
    {
        return Country::ES;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.es';
    }
}
