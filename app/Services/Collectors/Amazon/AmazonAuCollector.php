<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonAuCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_au';
    }

    public function name(): string
    {
        return 'Amazon.com.au';
    }

    public function country(): Country
    {
        return Country::AU;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.com.au';
    }
}
