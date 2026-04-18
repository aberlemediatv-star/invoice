<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonPlCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_pl';
    }

    public function name(): string
    {
        return 'Amazon.pl';
    }

    public function country(): Country
    {
        return Country::PL;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.pl';
    }
}
