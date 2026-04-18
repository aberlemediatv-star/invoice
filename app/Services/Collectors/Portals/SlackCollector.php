<?php

namespace App\Services\Collectors\Portals;

use App\Enums\Country;

class SlackCollector extends AbstractSaaSPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'slack';
    }

    public function name(): string
    {
        return 'Slack';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://slack.com/signin';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://my.slack.com/admin/billing';
    }

    protected function saasSeller(): string
    {
        return 'Slack Technologies, LLC';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'slack_browser';
    }
}
