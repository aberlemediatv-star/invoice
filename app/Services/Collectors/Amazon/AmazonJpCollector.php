<?php

namespace App\Services\Collectors\Amazon;

use App\Enums\Country;

class AmazonJpCollector extends AbstractAmazonMarketplaceCollector
{
    public function key(): string
    {
        return 'amazon_jp';
    }

    public function name(): string
    {
        return 'Amazon.co.jp';
    }

    public function country(): Country
    {
        return Country::JP;
    }

    protected function amazonHostname(): string
    {
        return 'www.amazon.co.jp';
    }
}
