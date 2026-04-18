<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonMxCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_mx';
    }

    public function name(): string
    {
        return 'Amazon.com.mx';
    }

    public function country(): Country
    {
        return Country::MX;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.com.mx';
    }
}
