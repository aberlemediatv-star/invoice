<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class VistaprintDeCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'vistaprint_de';
    }

    public function name(): string
    {
        return 'Vistaprint (DE)';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.vistaprint.de/vp/ns/sign_in.aspx';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.vistaprint.de/mxp/my-account/orders';
    }

    protected function saasSeller(): string
    {
        return 'Cimpress Deutschland GmbH';
    }

    protected function saasCurrency(): string
    {
        return 'EUR';
    }

    protected function saasMetadataSource(): string
    {
        return 'vistaprint_de_browser';
    }
}
