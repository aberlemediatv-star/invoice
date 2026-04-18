<?php

namespace App\Services\Collectors\UK;

use App\Enums\Country;
use App\Services\Collectors\Amazon\AbstractAmazonMarketplaceCollector;

class AmazonUkCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_uk';
    }

    public function name(): string
    {
        return 'Amazon.co.uk';
    }

    public function country(): Country
    {
        return Country::UK;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.co.uk';
    }
}
