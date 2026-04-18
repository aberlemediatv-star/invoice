<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class NotionCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'notion';
    }

    public function name(): string
    {
        return 'Notion';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.notion.so/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.notion.so/settings/plans';
    }

    protected function saasSeller(): string
    {
        return 'Notion Labs, Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'notion_browser';
    }
}
