<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class OvernightPrintsCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'overnightprints';
    }

    public function name(): string
    {
        return 'Overnight Prints';
    }

    public function country(): Country
    {
        return Country::US;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.overnightprints.com/login';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.overnightprints.com/my-account';
    }

    protected function saasSeller(): string
    {
        return 'Overnight Prints, Inc.';
    }

    protected function saasCurrency(): string
    {
        return 'USD';
    }

    protected function saasMetadataSource(): string
    {
        return 'overnightprints_browser';
    }
}
